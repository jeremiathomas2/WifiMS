<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class VoucherPdfController extends Controller
{
    public function voucher(Voucher $voucher): \Symfony\Component\HttpFoundation\Response
    {
        return $this->render(collect([$voucher]), $voucher->pin);
    }

    public function batch(VoucherBatch $batch): \Symfony\Component\HttpFoundation\Response
    {
        $vouchers = Voucher::query()->where('batch_id', $batch->id)->orderBy('id')->get();

        return $this->render($vouchers, $batch->name);
    }

    private function render(Collection $vouchers, string $label): \Symfony\Component\HttpFoundation\Response
    {
        $pdf = Pdf::loadView('pdf.voucher', [
            'vouchers' => $vouchers,
            'company' => Setting::get('company.name', 'OnLink Net'),
            'city' => (string) Setting::get('company.city', ''),
            'currency' => (string) config('payment.currency', 'TZS'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('vouchers-'.Str::slug((string) $label).'.pdf');
    }
}