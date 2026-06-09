import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import admin from '@/routes/admin';

interface AvailableFeature {
    value: string;
    label: string;
}

interface Church {
    id: string;
    name: string;
    slug: string;
    is_active: boolean;
    users_count: number;
    features: Record<string, boolean>;
}

interface Props {
    churches: Church[];
    available_features: AvailableFeature[];
}

export default function AdminChurches({ churches, available_features }: Props) {
    function toggleFeature(church: Church, feature: string, enabled: boolean) {
        router.put(
            admin.churches.features.update({ church: church.id }).url,
            { feature, is_enabled: enabled },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Church Management" />
            <div className="mx-auto max-w-7xl px-4 py-8">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold">Church Management</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Manage churches and enable features per church.</p>
                </div>

                <div className="overflow-hidden rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">Church</th>
                                <th className="px-4 py-3 text-left font-medium">Status</th>
                                <th className="px-4 py-3 text-left font-medium">Members</th>
                                {available_features.map((f) => (
                                    <th key={f.value} className="px-4 py-3 text-center font-medium">
                                        {f.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {churches.map((church) => (
                                <tr key={church.id} className="hover:bg-muted/30">
                                    <td className="px-4 py-3">
                                        <div className="font-medium">{church.name}</div>
                                        <div className="text-muted-foreground text-xs">{church.slug}</div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge variant={church.is_active ? 'default' : 'secondary'}>
                                            {church.is_active ? 'Active' : 'Inactive'}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">{church.users_count}</td>
                                    {available_features.map((f) => (
                                        <td key={f.value} className="px-4 py-3 text-center">
                                            <Checkbox
                                                checked={church.features[f.value] ?? false}
                                                onCheckedChange={(checked) => toggleFeature(church, f.value, !!checked)}
                                            />
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>

                    {churches.length === 0 && (
                        <div className="py-12 text-center text-muted-foreground">No churches found.</div>
                    )}
                </div>
            </div>
        </>
    );
}

AdminChurches.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '#' },
        { title: 'Churches', href: admin.churches.index().url },
    ],
};
