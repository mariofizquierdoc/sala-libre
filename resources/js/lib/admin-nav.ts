import { CalendarDays, Globe } from 'lucide-react';
import { calendar } from '@/routes/admin';
import type { NavItem } from '@/types';

/** Main admin navigation, shared by the sidebar and header layouts. */
export const adminNavItems: NavItem[] = [
    {
        title: 'Calendario',
        href: calendar(),
        icon: CalendarDays,
    },
];

export const adminFooterNavItems: NavItem[] = [
    {
        title: 'Ver calendario público',
        href: '/',
        icon: Globe,
    },
];
