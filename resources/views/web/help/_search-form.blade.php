<form action="{{ route('help.search') }}" method="GET" role="search" class="{{ ($inCard ?? false) ? 'mt-4' : 'mt-6' }} flex gap-2">
    <label for="help-search" class="sr-only">Search the help center</label>
    <input id="help-search" type="search" name="q" value="{{ $query ?? '' }}" placeholder="Search articles" required
           class="h-10 min-w-0 flex-1 rounded-lg border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
    <button type="submit" class="h-10 shrink-0 rounded-lg bg-foreground px-4 text-sm font-medium text-background transition-opacity hover:opacity-90">Search</button>
</form>
