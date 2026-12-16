@php($processSteps = config('kings.working_process'))
<div class="process-grid process-grid--six">
    @foreach ($processSteps as $index => $step)
        <div class="process-step reveal">
            <span>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ $step['title'] }}</h3>
            <p>{{ $step['detail'] }}</p>
        </div>
    @endforeach
</div>
