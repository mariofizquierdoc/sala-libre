import { CalendarDays, Globe, Users } from 'lucide-react';
import { calendar } from '@/routes/admin';
import { index as adminsIndex } from '@/routes/admin/admins';
import type { NavItem } from '@/types';

/** Main admin navigation, shared by the sidebar and header layouts. */
export const adminNavItems: NavItem[] = [
    {
        title: 'Calendario',
        href: calendar(),
        icon: CalendarDays,
    },
    {
        title: 'Administradores',
        href: adminsIndex(),
        icon: Users,
    },
];

export const adminFooterNavItems: NavItem[] = [
    {
        title: 'Ver calendario público',
        href: '/',
        icon: Globe,
    },
];
