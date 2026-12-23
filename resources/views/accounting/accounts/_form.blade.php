<div class="section-card">
    <div class="section-title">Account Details</div>
    <p class="section-desc">Max nested level is {{ $maxNested }}.</p>

    <div class="grid grid-cols-1 gap-4">
        <div>
            <label class="f-label">Name <span class="f-required">*</span></label>
            <input type="text" name="name" class="f-input @error('name') border-red-400 @enderror"
                value="{{ old('name', $account->name ?? '') }}" required />
            @error('name') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label">Parent <span class="f-required">*</span></label>
            <select name="parent_id" class="tom-select f-input account-parent-tree @error('parent_id') border-red-400 @enderror"
                data-placeholder="Select parent" data-max-options="500" data-tree-select="true" required>
                <option value="">Select parent</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}"
                        data-name="{{ $parent->name }}"
                        data-path="{{ $parent->path ?? $parent->name }}"
                        data-level="{{ $parent->level }}"
                        @selected((string) old('parent_id', $account->parent_id ?? '') === (string) $parent->id)>
                        {{ $parent->name }}
                    </option>
                @endforeach
            </select>
            @error('parent_id') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_posting" value="1" class="w-4 h-4 rounded text-accent-400"
                    @checked(old('is_posting', $account->is_posting ?? false)) />
                <span class="text-sm text-slate-600 dark:text-slate-300 font-medium">Is posting</span>
            </label>
            @error('is_posting') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="flex items-center gap-2 {{ ($hasPosting ?? false) ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                <input type="checkbox" name="is_active" value="1" class="w-4 h-4 rounded text-accent-400"
                    @checked(($hasPosting ?? false) ? true : old('is_active', $account->is_active ?? true))
                    @disabled($hasPosting ?? false) />
                <span class="text-sm text-slate-600 dark:text-slate-300 font-medium">Active</span>
            </label>
            @if ($hasPosting ?? false)
                <input type="hidden" name="is_active" value="1" />
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Account with expenses must stay active.</p>
            @endif
            @error('is_active') <p class="f-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
