<x-mail::message>
# {{ __('Email berhasil terkirim') }} 🎉

{{ __('Konfigurasi email :app sudah benar. Email verifikasi akun dan atur ulang kata sandi akan terkirim lewat server yang sama.', ['app' => config('app.name')]) }}

<x-mail::panel>
{{ __('Server') }}: {{ config('mail.mailers.smtp.host') }}:{{ config('mail.mailers.smtp.port') }}<br>
{{ __('Pengirim') }}: {{ config('mail.from.address') }}
</x-mail::panel>

{{ __('Salam,') }}<br>
{{ config('app.name') }}
</x-mail::message>
