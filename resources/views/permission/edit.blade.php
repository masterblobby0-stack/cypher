<form action="{{ route('permissions.update', $permission->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[20px] md:gap-[25px]">
        <!-- Name -->
        <div class="sm:col-span-2">
            <label class="mb-[10px] text-black dark:text-white font-medium block">Permission Name</label>
            <input type="text" name="name" required value="{{ $permission->name }}"
                class="h-[55px] rounded-md text-black dark:text-white border border-gray-200 dark:border-[#172036] bg-white dark:bg-[#0c1427] px-[17px] block w-full outline-0 focus:border-primary-500"
                placeholder="Enter Permission Name">
                @error('name')
                    <span class="invalid-name" role="alert">
                        <strong class="text-danger-700">{{ $message }}</strong>
                    </span>
                @enderror
        </div>

        <!-- Roles -->
        <div class="sm:col-span-2">
            @if(!$roles->isEmpty())
                <h6>{{__('Assign Permission to Roles')}}</h6>
                @foreach ($roles as $role)
                    <div class="custom-control custom-checkbox">
                        {{Form::checkbox('roles[]',$role->id,false, ['class'=>'custom-control-input','id' =>'role'.$role->id])}}
                        {{Form::label('role'.$role->id, __(ucfirst($role->name)),['class'=>'custom-control-label '])}}
                    </div>
                @endforeach
            @endif
            @error('roles')
            <span class="invalid-roles" role="alert">
                    <strong class="text-danger">{{ $message }}</strong>
                </span>
            @enderror
        </div>
    </div>

    <!-- Submit Button -->
    <div class="mt-[25px] text-right">
        <button type="submit"
            class="bg-primary-500 text-white py-[12px] px-[26.5px] rounded-md hover:bg-primary-400 transition-all">
            <span class="inline-block relative pl-[25px]">
                <i class="material-symbols-outlined !text-[20px] absolute left-0 top-1/2 -translate-y-1/2">
                    add
                </i>
                {{ __('Create Permission') }}
            </span>
        </button>
    </div>
</form>
