/** Shared look for native form controls (native pickers on phones). */
export const fieldClass =
    'h-11 w-full rounded-xl border border-input bg-card px-3 text-sm outline-none transition-[border-color,box-shadow] placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/30 aria-invalid:border-destructive disabled:cursor-not-allowed disabled:opacity-60 sm:h-10';

export const textareaClass = `${fieldClass} h-auto min-h-20 py-2.5 leading-relaxed sm:h-auto`;
