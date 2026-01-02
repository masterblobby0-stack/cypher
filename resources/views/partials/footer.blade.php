{{-- Footer --}}
<footer class="border-t border-border bg-card mt-auto">
    <div class="px-4 md:px-6 py-3">
        <div class="flex flex-col md:flex-row items-center justify-between gap-2">
            {{-- Copyright --}}
            <div class="flex items-center gap-2 text-[11px] text-muted-foreground">
                <span>© {{ date('Y') }}</span>
                <a href="https://radiax.co.ke" target="_blank" class="font-medium text-primary hover:text-primary/80 transition-colors">
                    Radiax Solutions Limited
                </a>
                <span class="hidden sm:inline">•</span>
                <span class="hidden sm:inline">All rights reserved</span>
            </div>

            {{-- Links --}}
            <div class="flex items-center gap-3 text-[11px]">
                <a href="/docs" class="text-muted-foreground hover:text-foreground transition-colors">
                    Documentation
                </a>
                <span class="text-border">|</span>
                <a href="/support" class="text-muted-foreground hover:text-foreground transition-colors">
                    Support
                </a>
                <span class="text-border">|</span>
                <a href="/privacy" class="text-muted-foreground hover:text-foreground transition-colors">
                    Privacy
                </a>
            </div>
        </div>
    </div>
</footer>