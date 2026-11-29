{{-- Format berkas yang diizinkan (dipilih guru). $selected = array kunci grup terpilih --}}
<div class="p-5 rounded-2xl border-2 border-black bg-white space-y-3">
    <input type="hidden" name="allowed_formats_present" value="1">
    <label class="block text-xs font-black text-black uppercase tracking-wider">
        <i class="fas fa-file-shield mr-1"></i> Format Berkas yang Diizinkan
    </label>
    <div class="flex flex-wrap gap-3">
        @foreach(\App\Models\LmsAssignment::FORMAT_GROUPS as $key => $g)
            <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border-2 border-black text-xs font-black cursor-pointer hover:bg-gray-50">
                <input type="checkbox" name="allowed_formats[]" value="{{ $key }}"
                       class="rounded border-black"
                       {{ in_array($key, (array) $selected) ? 'checked' : '' }}>
                {{ $g['label'] }}
                @if($g['inline'])
                    <span class="text-[10px] font-bold text-emerald-700">(bisa dilihat langsung)</span>
                @else
                    <span class="text-[10px] font-bold text-gray-500">(harus diunduh)</span>
                @endif
            </label>
        @endforeach
    </div>
    <p class="text-[11px] text-gray-600 font-bold leading-tight">
        Disarankan <strong>PDF dan Foto</strong> agar Anda bisa membuka jawaban siswa langsung di LMS. Siswa tidak dapat mengirim format di luar pilihan ini. Jika tidak ada yang dipilih, semua format yang didukung diizinkan.
    </p>
</div>
