import { Slot } from "@radix-ui/react-slot"
import { cva, type VariantProps } from "class-variance-authority"
import * as React from "react"

import { Spinner } from "@/components/ui/spinner"
import { cn } from "@/lib/utils"

const buttonVariants = cva(
  "relative inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-[color,box-shadow] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive",
  {
    variants: {
      variant: {
        // The main action: brand gradient, a slight press, and a flowing gradient while loading.
        default:
          "btn-brand text-primary-foreground shadow-xs transition duration-150 hover:brightness-110 hover:shadow-md hover:shadow-brand-violet/25 active:scale-98 motion-reduce:active:scale-100 data-loading:disabled:opacity-100",
        destructive:
          "bg-destructive text-white shadow-xs hover:bg-destructive/90 focus-visible:ring-destructive/20 dark:focus-visible:ring-destructive/40",
        outline:
          "border border-input bg-background shadow-xs hover:bg-accent hover:text-accent-foreground",
        secondary:
          "bg-secondary text-secondary-foreground shadow-xs hover:bg-secondary/80",
        ghost: "hover:bg-accent hover:text-accent-foreground",
        link: "text-primary underline-offset-4 hover:underline",
      },
      // An icon tightens the padding. While loading, the icon sits inside the hidden label.
      size: {
        default: "h-9 px-4 py-2 has-[>svg,>[data-label]>svg]:px-3",
        sm: "h-8 rounded-md px-3 has-[>svg,>[data-label]>svg]:px-2.5",
        lg: "h-10 rounded-md px-6 has-[>svg,>[data-label]>svg]:px-4",
        icon: "size-9",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  }
)

function Button({
  className,
  variant,
  size,
  asChild = false,
  loading = false,
  disabled,
  children,
  ...props
}: React.ComponentProps<"button"> &
  VariantProps<typeof buttonVariants> & {
    asChild?: boolean
    /** Shows a spinner in place of the label (same size) and blocks clicks until done. */
    loading?: boolean
  }) {
  const Comp = asChild ? Slot : "button"
  const showLoading = loading && !asChild

  return (
    <Comp
      data-slot="button"
      data-loading={showLoading || undefined}
      aria-busy={showLoading || undefined}
      disabled={asChild ? disabled : disabled || showLoading}
      className={cn(buttonVariants({ variant, size, className }))}
      {...props}
    >
      {showLoading ? (
        <>
          <span
            data-label=""
            className="invisible inline-flex items-center gap-2"
          >
            {children}
          </span>
          {/* Wrapped, so the spinner does not count as an icon and shrink the padding. */}
          <span className="absolute">
            <Spinner />
          </span>
        </>
      ) : (
        children
      )}
    </Comp>
  )
}

export { Button, buttonVariants }
