declare namespace App.Data.Http.Controllers.Api.AgentController {
    export type AgentData = {
        agent_id: string;
        name: string;
        description: string | null;
        status: string;
        last_heartbeat_at: string | null;
        created_at: string | null;
        updated_at: any | string | null;
    };
}
declare namespace App.Data.Inertia {
    export type ConversationListItemData = {
        conversation: any;
        message_count: number;
        last_message: any | null;
    };
    export type InertiaAuthData = {
        user: App.Models.User;
    };
    export type InertiaQuoteData = {
        message: string;
        author: string;
    };
    export type InertiaSharedData = {
        name: string;
        quote: App.Data.Inertia.InertiaQuoteData;
        ziggy: App.Data.Inertia.InertiaZiggyData;
        sidebarOpen: boolean;
        errors: object;
        auth: App.Data.Inertia.InertiaAuthData | null;
    };
    export type InertiaZiggyData = {
        url: string;
        port: number;
        defaults: Array<any>;
        routes: Array<any>;
        location: string;
    };
}
declare namespace App.Models {
    export type Agent = {
        id: number;
        agent_id: string;
        name: string | null;
        description: string | null;
        status: string;
        last_heartbeat_at: string | null;
        created_at: string | null;
        updated_at: string | null;
    };
    export type User = {
        id: number;
        name: string;
        email: string;
        email_verified_at: string | null;
        created_at: string | null;
        updated_at: string | null;
    };
}
