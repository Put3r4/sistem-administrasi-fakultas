@props([
    'name',
    'id' => null,
    'label' => 'Dosen Pembimbing',
    'selected' => null,
    'placeholder' => 'Pilih Dosen...',
    'wajib' => false,
    'bantuan' => null,
    'galat' => null,
    'disabled' => false,
    'dosenList' => null,
    'prodiId' => null,
    'prodiAlpine' => null,
])

<x-pemilih-dosen
    :name="$name"
    :id="$id"
    :label="$label"
    :selected="$selected"
    :placeholder="$placeholder"
    :wajib="$wajib"
    :bantuan="$bantuan"
    :galat="$galat"
    :disabled="$disabled"
    :dosenList="$dosenList"
    :prodi-id="$prodiId"
    :prodi-alpine="$prodiAlpine"
    {{ $attributes }}
/>
