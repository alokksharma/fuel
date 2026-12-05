import { Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    KeyRound,
    LayoutDashboard,
    LogOut,
    Shield,
    ShieldCheck,
} from 'lucide-react';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import type { NavItem } from '@/types';

const adminNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/admin/dashboard',
        icon: LayoutDashboard,
    },
    {
        title: 'Tenants',
        href: '/admin/tenants',
        icon: Building2,
    },
    {
        title: 'Roles',
        href: '/admin/roles',
        icon: ShieldCheck,
    },
    {
        title: 'Permissions',
        href: '/admin/permissions',
        icon: KeyRound,
    },
];

export function AdminSidebar() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
    const getInitials = useInitials();
    const admin = auth.admin;

    const handleLogout = () => {
        router.post('/admin/logout');
    };

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/admin/dashboard" prefetch>
                                <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                                    <Shield className="size-4" />
                                </div>
                                <div className="ml-1 grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-semibold">
                                        Admin Panel
                                    </span>
                                    <span className="truncate text-xs text-muted-foreground">
                                        System Control
                                    </span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup className="px-2 py-0">
                    <SidebarGroupLabel>Administration</SidebarGroupLabel>
                    <SidebarMenu>
                        {adminNavItems.map((item) => {
                            const active =
                                item.href === '/admin/dashboard'
                                    ? isCurrentUrl(item.href)
                                    : isCurrentOrParentUrl(item.href);

                            return (
                                <SidebarMenuItem key={item.title}>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={active}
                                        tooltip={{ children: item.title }}
                                    >
                                        <Link href={item.href} prefetch>
                                            {item.icon && <item.icon />}
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            );
                        })}
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                {admin && (
                    <div className="flex flex-col gap-2 p-2">
                        <div className="flex items-center gap-2 rounded-lg border border-sidebar-border/70 p-2 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:border-0 group-data-[collapsible=icon]:p-0">
                            <Avatar className="h-8 w-8 shrink-0 overflow-hidden rounded-full">
                                <AvatarFallback className="rounded-lg bg-neutral-200 text-xs font-semibold text-black dark:bg-neutral-700 dark:text-white">
                                    {getInitials(admin.name)}
                                </AvatarFallback>
                            </Avatar>
                            <div className="grid flex-1 text-left text-xs leading-tight group-data-[collapsible=icon]:hidden">
                                <div className="flex items-center gap-1.5">
                                    <span className="truncate font-semibold">
                                        {admin.name}
                                    </span>
                                    <Badge
                                        variant="secondary"
                                        className="px-1.5 py-0 text-[10px]"
                                    >
                                        {admin.role}
                                    </Badge>
                                </div>
                                <span className="truncate text-muted-foreground">
                                    {admin.email}
                                </span>
                            </div>
                        </div>

                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton
                                    onClick={handleLogout}
                                    tooltip={{ children: 'Sign out' }}
                                    className="text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/40"
                                >
                                    <LogOut />
                                    <span>Log out</span>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </div>
                )}
            </SidebarFooter>
        </Sidebar>
    );
}
