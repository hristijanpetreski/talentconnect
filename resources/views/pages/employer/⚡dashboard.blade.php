<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Employer dashboard')] class extends Component {
    //
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-2">
    <flux:heading size="xl" level="1">{{ __('Employer dashboard') }}</flux:heading>
    <flux:text>{{ __('Coming soon.') }}</flux:text>
</div>
