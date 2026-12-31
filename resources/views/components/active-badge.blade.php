{{--
    Badge status aktif/nonaktif untuk data master dan akun pengguna.

    <x-active-badge :active="$category->is_active" />
--}}
@props(['active' => false])

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold',
    'bg-success-subtle text-success-strong' => $active,
    'bg-slate-100 text-slate-600' => ! $active,
]) }}>
    <span @class(['h-1.5 w-1.5 rounded-full', 'bg-success' => $active, 'bg-slate-400' => ! $active]) aria-hidden="true"></span>
    {{ $active ? 'Aktif' : 'Nonaktif' }}
</span>
