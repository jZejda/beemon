import { PanelLeftClose, PanelLeftOpen } from 'lucide-react';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';

/** Sbalení menu na počítači. Na mobilu menu otevírá tlačítko v záhlaví stránky. */
export function SidebarToggle() {
    const { state, isMobile, toggleSidebar } = useSidebar();

    if (isMobile) {
        return null;
    }

    const label = state === 'expanded' ? 'Sbalit menu' : 'Rozbalit menu';
    const Icon = state === 'expanded' ? PanelLeftClose : PanelLeftOpen;

    return (
        <SidebarGroup className="group-data-[collapsible=icon]:p-0">
            <SidebarGroupContent>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            onClick={toggleSidebar}
                            tooltip={`${label} (Ctrl+B)`}
                            className="text-neutral-600 hover:text-neutral-800 dark:text-neutral-300 dark:hover:text-neutral-100"
                        >
                            <Icon className="h-5 w-5" />
                            <span>{label}</span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    );
}
