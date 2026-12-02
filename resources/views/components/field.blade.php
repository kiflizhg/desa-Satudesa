@props(['name', 'label', 'type' => 'text', 'value' => '', 'options' => [], 'required' => true, 'accept' => '.jpg,.jpeg,.png,.webp'])
<div>
    <label for="{{ $name }}" class="mb-2 block text-sm font-bold text-slate-700">{{ $label }} @if($required)<span aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="4" class="field" @required($required)>{{ old($name, $value) }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" class="field" @required($required)>@foreach($options as $key => $text)<option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>@endforeach</select>
    @elseif($type === 'checkbox')
        <input type="hidden" name="{{ $name }}" value="0"><input id="{{ $name }}" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $value)) class="size-5 accent-green-800">
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if(!in_array($type, ['password','file'])) value="{{ old($name, $value) }}" @endif @if($type === 'number') step="any" min="0" @endif @if($type === 'file') accept="{{ $accept }}" @endif class="field" @required($required) {{ $attributes }}>
    @endif
    @error($name)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
