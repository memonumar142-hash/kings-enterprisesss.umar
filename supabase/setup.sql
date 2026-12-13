-- Kings Enterprises - Supabase setup
-- Run this once in the Supabase dashboard: SQL Editor -> New query -> Run.
-- It does not create the product tables: Laravel migrations create them.

-- ---------------------------------------------------------------------------
-- 1. Storage bucket
--    One public bucket holds every company folder:
--      indian-oil/products, indian-oil/winter-collection,
--      hpcl/products,      hpcl/winter-collection,
--      bpcl/products,      bpcl/winter-collection,
--      mgl/products,       mgl/winter-collection
-- ---------------------------------------------------------------------------

insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values (
    'kings-enterprises',
    'kings-enterprises',
    true,
    4194304,
    array['image/jpeg', 'image/png', 'image/webp']
)
on conflict (id) do update
    set public = true,
        file_size_limit = 4194304,
        allowed_mime_types = array['image/jpeg', 'image/png', 'image/webp'];

-- Anyone may look at a product picture.
drop policy if exists "kings product pictures are public" on storage.objects;
create policy "kings product pictures are public"
    on storage.objects for select
    to anon, authenticated
    using (bucket_id = 'kings-enterprises');

-- No insert, update or delete policy is created on purpose.
-- Uploads and deletes use the server-side service role key, which bypasses RLS.

-- ---------------------------------------------------------------------------
-- 2. Product tables: visitors read active products, nobody writes from a browser
-- ---------------------------------------------------------------------------

alter table public.company_products enable row level security;
alter table public.company_product_images enable row level security;

drop policy if exists "active products are readable" on public.company_products;
create policy "active products are readable"
    on public.company_products for select
    to anon, authenticated
    using (is_active = true);

drop policy if exists "product pictures are readable" on public.company_product_images;
create policy "product pictures are readable"
    on public.company_product_images for select
    to anon, authenticated
    using (true);

-- ---------------------------------------------------------------------------
-- 3. Checks
-- ---------------------------------------------------------------------------

select 'bucket' as check, id, public
from storage.buckets
where id = 'kings-enterprises';

select 'policies' as check, schemaname, tablename, policyname, cmd
from pg_policies
where tablename in ('company_products', 'company_product_images', 'objects')
order by tablename, policyname;
