import type { BreadcrumbItem } from "@/types";

import AppLayoutTemplate from "@/layouts/app/app-sidebar-layout";

export default function AppLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    return <AppLayoutTemplate breadcrumbs={breadcrumbs}>{children}</AppLayoutTemplate>;
}
