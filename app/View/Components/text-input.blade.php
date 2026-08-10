@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-[#093D31] focus:ring-[#093D31] rounded-md shadow-sm']) }}>
