@extends('layouts.admin', [
    'pageTitle' => 'Pengaturan Aplikasi',
    'pageHeader' => 'Pengaturan Aplikasi',
    'navContext' => 'settings'
])

@section('admin_content')
<div class="w-full">
    <span class="sr-only">Pengaturan Aplikasi</span>
    @if (session('status'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-semibold flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white rounded-xl shadow-sm overflow-hidden">
        @csrf

        <div class="px-6 py-4 bg-slate-50/75">
            <h3 class="text-sm font-semibold text-slate-800">Integrasi AI</h3>
            <p class="text-xs text-slate-500 mt-0.5">Pilih layanan untuk mengekstrak klaim, bukti, dan penalaran di CER Studio.</p>
        </div>

        @php
            $active = old('provider', $activeProvider);
            $field = 'block w-full mt-1.5 px-3.5 py-2.5 bg-slate-50 rounded-lg text-sm font-normal text-slate-800';
        @endphp
        <div class="p-6 space-y-5">
            @if ($errors->any())
                <p role="alert" class="text-sm text-rose-600">{{ $errors->first() }}</p>
            @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs font-semibold text-slate-700">
                <label id="provider-field" @class(['md:col-span-2' => $active === 'gemini'])>Provider
                    <select name="provider" class="{{ $field }}">
                        <option value="gemini">Google Gemini (AI Studio)</option>
                        <option value="openai" @selected($active === 'openai')>OpenAI-compatible</option>
                        <option value="anthropic" @selected($active === 'anthropic')>Anthropic-compatible</option>
                    </select>
                </label>
                <label id="model-field" @if($active === 'gemini') hidden @endif>Model
                    <input name="model" class="{{ $field }}" maxlength="200" required spellcheck="false">
                </label>
                <label id="auth-field" hidden>Autentikasi
                    <select name="auth_type" class="{{ $field }}">
                        <option value="x-api-key">x-api-key</option>
                        <option value="bearer">Bearer token</option>
                    </select>
                </label>
                <label id="url-field" class="md:col-span-2" @if($active === 'gemini') hidden @endif>Base URL
                    <input type="url" name="base_url" list="router-urls" class="{{ $field }}" required spellcheck="false">
                    <datalist id="router-urls">
                        @foreach(config('services.router_urls') as $url)
                            <option value="{{ $url }}"></option>
                        @endforeach
                    </datalist>
                    <span id="provider-help" class="block mt-2 text-xs font-normal text-slate-500"></span>
                </label>
            </div>
            <div>
                <label for="api_key" class="block text-xs font-semibold text-slate-700 mb-1.5">API Key</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <div class="relative flex-1">
                        <input type="password"
                               id="api_key"
                               name="api_key"
                               maxlength="4096"
                               class="w-full px-3.5 py-2.5 bg-slate-50 rounded-lg text-sm text-slate-800 font-mono focus:outline-none transition"
                               placeholder="AIzaSy..."
                               autocomplete="new-password">
                        <button type="button"
                                id="toggle-key-visibility"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none"
                                title="Lihat/Sembunyikan API Key">
                            <svg id="eye-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>

                    <button type="button"
                            id="btn-test-connection"
                            class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-2 whitespace-nowrap disabled:opacity-50">
                        <span id="btn-test-text">Test Connection</span>
                        <span id="btn-test-spinner" class="hidden">
                            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </button>
                </div>

                <div role="status" id="test-result-box" class="hidden mt-3 p-3 rounded-lg text-xs font-medium"></div>

            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 flex items-center justify-between">
            <button type="submit" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                Simpan Perubahan
            </button>
            <a href="{{ route('admin.dashboard') }}" class="text-xs font-medium text-slate-500 hover:text-slate-700 transition">
                Batal
            </a>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const testBtn = document.getElementById('btn-test-connection');
    const testText = document.getElementById('btn-test-text');
    const testSpinner = document.getElementById('btn-test-spinner');
    const resultBox = document.getElementById('test-result-box');
    const keyInput = document.getElementById('api_key');
    const toggleBtn = document.getElementById('toggle-key-visibility');

    if (toggleBtn && keyInput) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = keyInput.type === 'password';
            keyInput.type = isPassword ? 'text' : 'password';
        });
    }

    const form = keyInput.form;
    const {provider, base_url: url, model} = form.elements;
    const profiles = @json($profiles);
    const help = document.getElementById('provider-help');

    function updateKey() {
        const profile = profiles[provider.value];
        const saved = profile.saved && url.value.replace(/\/+$/, '') === profile.base_url;
        keyInput.placeholder = saved ? 'Tersimpan. Kosongkan untuk tetap memakai kunci ini.' : 'Masukkan API key';
        keyInput.required = provider.value !== 'gemini' && !saved;
    }

    function loadProfile() {
        const profile = profiles[provider.value];
        const anthropic = provider.value === 'anthropic';
        const gemini = provider.value === 'gemini';
        document.getElementById('provider-field').classList.toggle('md:col-span-2', gemini);
        document.getElementById('model-field').hidden = gemini;
        document.getElementById('url-field').hidden = gemini;
        model.disabled = gemini;
        url.disabled = gemini;
        document.getElementById('auth-field').hidden = !anthropic;
        document.getElementById('url-field').classList.toggle('md:col-span-2', !anthropic);
        form.elements.auth_type.disabled = !anthropic;
        form.elements.auth_type.value = profile.auth_type ?? 'x-api-key';
        url.value = profile.base_url;
        model.value = profile.model;
        model.placeholder = 'ID model dari dasbor provider';
        help.textContent = {
            openai: 'Gunakan Base URL dari provider. CERFlow menambahkan /chat/completions secara otomatis.',
            anthropic: 'Sertakan versi API, misalnya /v1. CERFlow menambahkan /messages secara otomatis.',
        }[provider.value] ?? '';
        keyInput.type = 'password';
        keyInput.value = '';
        updateKey();
    }

    provider.addEventListener('change', loadProfile);
    url.addEventListener('input', () => {
        keyInput.value = '';
        updateKey();
    });
    form.addEventListener('input', () => resultBox.classList.add('hidden'));
    loadProfile();
    form.elements.auth_type.value = {{ Js::from(old('auth_type')) }} ?? form.elements.auth_type.value;
    model.value = {{ Js::from(old('model')) }} ?? model.value;
    if (!url.disabled) url.value = {{ Js::from(old('base_url')) }} ?? url.value;
    updateKey();

    testBtn.addEventListener('click', async () => {
        if (!form.reportValidity()) return;
        const payload = Object.fromEntries(new FormData(form));

        testBtn.disabled = true;
        testText.innerText = 'Testing...';
        testSpinner.classList.remove('hidden');
        resultBox.classList.add('hidden');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('{{ route('api.ai.test') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (JSON.stringify(payload) !== JSON.stringify(Object.fromEntries(new FormData(form)))) return;
            if (res.ok && data.status === 'success') {
                resultBox.className = 'mt-3 p-3 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-800';
                resultBox.innerText = '✓ ' + (data.message || 'Koneksi berhasil! API Key valid.');
                Toast.success('Koneksi API berhasil!');
            } else {
                resultBox.className = 'mt-3 p-3 rounded-lg text-xs font-medium bg-rose-50 text-rose-700';
                resultBox.innerText = '✗ ' + (data.message || 'Koneksi gagal.');
                Toast.error(data.message || 'Koneksi gagal.');
            }
            resultBox.classList.remove('hidden');
        } catch (err) {
            resultBox.className = 'mt-3 p-3 rounded-lg text-xs font-medium bg-rose-50 text-rose-700';
            resultBox.innerText = '✗ Gagal menghubungi server: ' + err.message;
            resultBox.classList.remove('hidden');
            Toast.error('Gagal menghubungi server.');
        } finally {
            testBtn.disabled = false;
            testText.innerText = 'Test Connection';
            testSpinner.classList.add('hidden');
        }
    });
});
</script>
@endpush
@endsection
