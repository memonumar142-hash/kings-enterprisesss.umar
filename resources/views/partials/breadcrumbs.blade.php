{{-- Breadcrumb trail. Pass $items as a list of ['label' => ..., 'url' => ...]. --}}
<nav class="breadcrumbs" aria-label="Breadcrumb">
    @foreach ($items as $item)
        @if (! $loop->last && ! empty($item['url']))
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            <x-icon name="chevron-right" />
        @else
            <span @if ($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
