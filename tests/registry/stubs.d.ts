/**
 * Stand-ins for what a site provides to the registry components (shadcn ui, utils, icons), so CI can
 * check the components against the npm package without a site. Their props are not checked here.
 */
declare module "@/components/ui/*" {
    export const Alert: any;
    export const AlertDescription: any;
    export const AlertTitle: any;
    export const Badge: any;
    export const Button: any;
    export const Dialog: any;
    export const DialogContent: any;
    export const DialogDescription: any;
    export const DialogFooter: any;
    export const DialogHeader: any;
    export const DialogTitle: any;
    export const DialogTrigger: any;
    export const Input: any;
    export const Label: any;
    export const Switch: any;
}

declare module "@/lib/utils" {
    export function cn(...classes: unknown[]): string;
}

declare module "lucide-react" {
    export const ChevronRight: any;
    export const Info: any;
    export const Lock: any;
    export const TriangleAlert: any;
}
