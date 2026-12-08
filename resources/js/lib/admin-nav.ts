import { usePage } from '@inertiajs/react';
import { CalendarDays, DoorOpen, Globe, Users } from 'lucide-react';
import { calendar } from '@/routes/admin';
import { index as roomsIndex } from '@/routes/admin/rooms';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavItem } from '@/types';

type AdminNavItem = NavItem & { adminOnly?: boolean };

const mainItems: AdminNavItem[] = [
    {
        title: 'Calendario',
        href: calendar(),
        icon: CalendarDays,
    },
    {
        title: 'Salas',
        href: roomsIndex(),
        icon: DoorOpen,
        adminOnly: true,
    },
    {
        title: 'Usuarios',
        href: usersIndex(),
        icon: Users,
        adminOnly: true,
    },
];

/** Main navigation, shared by the sidebar and header layouts: users only see the calendar. */
export function useMainNavItems(): NavItem[] {
    const { isAdmin } = usePage().props.auth;

    return mainItems.filter((item) => isAdmin || !item.adminOnly);
}

export const adminFooterNavItems: NavItem[] = [
    {
        title: 'Ver calendario público',
        href: '/',
        icon: Globe,
    },
];
