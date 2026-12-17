<div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-5 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">Arsip Berkas Work Order &amp; Checklist Kelengkapan Tagihan</h2>
            <p class="text-xs text-slate-500">Pastikan seluruh lampiran penagihan (WO Berstempel, Tanda Terima Service, Serial Number, dan Pernyataan Rekening) lengkap.</p>
        </div>

        @if ($wo)
            <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $wo->isBillingReady() ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                {{ $wo->isBillingReady() ? 'Siap Ditagihkan' : 'Belum Lengkap' }} ({{ $wo->checklistCompletedCount() }}/5)
            </span>
        @endif
    </div>

    @if (! $wo)
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs text-slate-600">
                Dokumen ini belum memiliki Work Order (WO) tertaut untuk arsip lampiran dan checklist penagihan.
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="createLinkedWorkOrder" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                    + Buat Work Order (WO) &amp; Checklist
                </button>
                <a href="{{ route('admin.bank-statement.pdf', ['bank_account_id' => $selectedBankId, 'sales_order_id' => $salesOrderId, 'sales_invoice_id' => $salesInvoiceId]) }}" target="_blank"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                    Cetak Surat Pernyataan Rekening
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Upload Berkas Lampiran (3 Slot) --}}
            <div class="lg:col-span-6 space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Lampiran Dokumen (PDF / JPG / PNG)</h3>

                {{-- Slot 1: WO Asli --}}
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-800">1. File Work Order (Asli / Awal)</span>
                        @if ($wo->wo_original_file_path)
                            <a href="{{ route('admin.wo.file', ['jobWorkOrder' => $wo, 'slot' => 'wo_original']) }}" target="_blank" class="text-indigo-600 font-semibold hover:underline">Lihat File &rarr;</a>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="file" wire:model="woOriginalUpload" accept=".pdf,.jpg,.jpeg,.png" class="flex-1 text-xs text-slate-600">
                        <button type="button" wire:click="uploadAttachment('wo_original')" class="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">Upload</button>
                    </div>
                    @error('woOriginalUpload') <div class="text-xs text-rose-600">{{ $message }}</div> @enderror
                </div>

                {{-- Slot 2: WO Stempel + TTD Vendor --}}
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-800">2. Scan WO Berstempel &amp; TTD Vendor (Notes #1)</span>
                        @if ($wo->wo_stamped_file_path)
                            <a href="{{ route('admin.wo.file', ['jobWorkOrder' => $wo, 'slot' => 'wo_stamped']) }}" target="_blank" class="text-indigo-600 font-semibold hover:underline">Lihat File &rarr;</a>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="file" wire:model="woStampedUpload" accept=".pdf,.jpg,.jpeg,.png" class="flex-1 text-xs text-slate-600">
                        <button type="button" wire:click="uploadAttachment('wo_stamped')" class="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">Upload</button>
                    </div>
                    @error('woStampedUpload') <div class="text-xs text-rose-600">{{ $message }}</div> @enderror
                </div>

                {{-- Slot 3: Tanda Terima Service --}}
                <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-800">3. Scan Tanda Terima Service (Notes #3)</span>
                        @if ($wo->service_receipt_file_path)
                            <a href="{{ route('admin.wo.file', ['jobWorkOrder' => $wo, 'slot' => 'service_receipt']) }}" target="_blank" class="text-indigo-600 font-semibold hover:underline">Lihat File &rarr;</a>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="file" wire:model="serviceReceiptUpload" accept=".pdf,.jpg,.jpeg,.png" class="flex-1 text-xs text-slate-600">
                        <button type="button" wire:click="uploadAttachment('service_receipt')" class="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">Upload</button>
                    </div>
                    @error('serviceReceiptUpload') <div class="text-xs text-rose-600">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Checklist 5 Poin + Cetak Surat Rekening --}}
            <div class="lg:col-span-6 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Checklist Kelengkapan Tagihan</h3>
                <div class="space-y-2 text-xs text-slate-800">
                    <label class="flex items-start gap-2.5 p-2 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" wire:model.live="checklist_wo_stamped" class="mt-0.5 rounded border-slate-300 text-emerald-600">
                        <span><strong>1. WO Distempel &amp; TTD Vendor:</strong> Kolom Vendor sudah distempel, tanda tangan, dan nama terang.</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" wire:model.live="checklist_bank_statement" class="mt-0.5 rounded border-slate-300 text-emerald-600">
                        <span><strong>2. Pernyataan No. Rekening Bank:</strong> Surat pernyataan rekening resmi bengkel terlampir.</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" wire:model.live="checklist_service_receipt" class="mt-0.5 rounded border-slate-300 text-emerald-600">
                        <span><strong>3. Tanda Terima Service:</strong> Sudah ditandatangani &amp; diberi nama oleh customer &amp; bengkel.</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" wire:model.live="checklist_serial_numbers" class="mt-0.5 rounded border-slate-300 text-emerald-600">
                        <span><strong>4. Serial Number Ban / Aki:</strong> Nomor seri lama &amp; baru sudah dicatat di PKB/Invoice (jika ada).</span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" wire:model.live="checklist_billing_name" class="mt-0.5 rounded border-slate-300 text-emerald-600">
                        <span><strong>5. Nama Perusahaan Penagihan:</strong> Kuitansi, Faktur Invoice &amp; dokumen sudah sesuai nama perusahaan klien.</span>
                    </label>
                </div>

                {{-- Cetak Dokumen Lampiran --}}
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="text-xs font-bold text-slate-800">Cetak Lampiran Tagihan Otomatis</div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <select wire:model.live="selectedBankId" class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                            @foreach ($banks as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->display_label }}</option>
                            @endforeach
                        </select>
                        <a href="{{ route('admin.bank-statement.pdf', ['bank_account_id' => $selectedBankId, 'job_work_order_id' => $wo->id, 'sales_invoice_id' => $salesInvoiceId]) }}" target="_blank"
                            class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold text-center shrink-0">
                            Cetak Pernyataan Rekening
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.wo.pdf', $wo) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 text-xs font-semibold">
                            Cetak PDF Work Order ({{ $wo->wo_number }})
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
