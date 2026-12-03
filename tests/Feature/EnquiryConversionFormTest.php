<?php

use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Models\Enquiry;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('pre-fills the subscription step when converting an enquiry', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(adminPanelUser());

    $enquiry = Enquiry::factory()->create(['status' => 'lead', 'name' => 'Lead Person']);

    $data = Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])
        ->mountAction('convert_to_member')
        ->get('mountedActions.0.data');

    expect($data['name'])->toBe('Lead Person')
        ->and($data['start_date'])->toContain(now()->toDateString())
        ->and($data['invoice_date'])->toContain(now()->toDateString())
        ->and($data['invoice_due_date'])->toContain(now()->toDateString())
        ->and($data['invoice_number'])->not->toBeEmpty()
        ->and($data['payment_method'])->toBe('cash');
});
