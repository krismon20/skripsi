<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-[#093D31] border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#0c4e3f] focus:bg-[#0c4e3f] active:bg-[#062a20] focus:outline-none focus:ring-2 focus:ring-[#093D31] focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
