{{-- A booking's type, icon and text (prototype SCR.typeTag), never colour alone. --}}
<span class="tico t-{{ $b->type->value }}"><i aria-hidden="true"></i>{{ $b->type->label() }}</span>
