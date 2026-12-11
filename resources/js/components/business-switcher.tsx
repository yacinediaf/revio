import { Link, router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, Plus, Store } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useIsMobile } from '@/hooks/use-mobile';
import { useTranslation } from '@/hooks/use-translation';
import { create } from '@/routes/businesses';
import { update } from '@/routes/current-business';
import type { BusinessSummary } from '@/types';

function BusinessLogo({ business }: { business: BusinessSummary | null }) {
    return (
        <div className="flex aspect-square size-8 shrink-0 items-center justify-center overflow-hidden rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
            {business?.logo_url ? (
                <img
                    src={business.logo_url}
                    alt=""
                    className="size-full object-cover"
                />
            ) : (
                <Store className="size-4" />
            )}
        </div>
    );
}

export function BusinessSwitcher() {
    const { currentBusiness, businesses } = usePage().props;
    const { state } = useSidebar();
    const isMobile = useIsMobile();
    const { t, direction } = useTranslation();

    const switchBusiness = (business: BusinessSummary) => {
        if (business.id === currentBusiness?.id) {
            return;
        }

        // Prefetched pages hold the previous business's data...
        router.flushAll();

        router.put(
            update.url(),
            { business_id: business.id },
            {
                preserveScroll: true,
                onSuccess: () => router.flushAll(),
            },
        );
    };

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                            data-test="business-switcher"
                        >
                            <BusinessLogo business={currentBusiness} />
                            <div className="grid flex-1 text-start text-sm leading-tight">
                                <span className="truncate font-semibold">
                                    {currentBusiness?.name ??
                                        t('No business yet')}
                                </span>
                                {currentBusiness && (
                                    <span className="truncate text-xs text-muted-foreground">
                                        {t(
                                            currentBusiness.role === 'owner'
                                                ? 'Owner'
                                                : 'Staff',
                                        )}
                                    </span>
                                )}
                            </div>
                            <ChevronsUpDown className="ms-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                        align="start"
                        side={
                            isMobile || state !== 'collapsed'
                                ? 'bottom'
                                : direction === 'rtl'
                                  ? 'left'
                                  : 'right'
                        }
                    >
                        {businesses.length > 0 && (
                            <>
                                <DropdownMenuLabel className="text-xs text-muted-foreground">
                                    {t('Businesses')}
                                </DropdownMenuLabel>
                                {businesses.map((business) => (
                                    <DropdownMenuItem
                                        key={business.id}
                                        onSelect={() =>
                                            switchBusiness(business)
                                        }
                                        className="gap-2"
                                    >
                                        <BusinessLogo business={business} />
                                        <span className="flex-1 truncate">
                                            {business.name}
                                        </span>
                                        {business.id ===
                                            currentBusiness?.id && <Check />}
                                    </DropdownMenuItem>
                                ))}
                                <DropdownMenuSeparator />
                            </>
                        )}
                        <DropdownMenuItem asChild>
                            <Link href={create()} className="gap-2">
                                <Plus className="size-4" />
                                {t('Create business')}
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
