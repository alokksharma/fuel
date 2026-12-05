import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Permission, Role, RoleFormData } from '@/types/role';

interface Props {
    role: Role;
    permissions: Permission[];
}

export default function Edit({ role, permissions }: Props) {
    const isSuperAdmin = role.name === 'Super Admin';

    const { data, setData, put, processing, errors } =
        useForm<RoleFormData>({
            name: role.name,
            permissions: role.permissions ? role.permissions.map((p) => p.name) : [],
        });

    const handlePermission = (permissionName: string) => {
        const updated = data.permissions.includes(permissionName)
            ? data.permissions.filter((p) => p !== permissionName)
            : [...data.permissions, permissionName];

        setData('permissions', updated);
    };

    const submit = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        put(`/roles/${role.id}`);
    };

    return (
        <>
            <Head title={`Edit Role - ${role.name}`} />
            <div className="p-6 max-w-3xl">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold">Edit Role: {role.name}</h1>
                    <p className="text-sm text-gray-500">Update role name and customize assigned permissions</p>
                </div>

                <form onSubmit={submit} className="space-y-6 bg-white p-6 rounded-lg shadow border border-gray-200">
                    <div>
                        <label className="block mb-2 font-medium text-gray-700">
                            Role Name <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            value={data.name}
                            disabled={isSuperAdmin}
                            onChange={(e) => setData('name', e.target.value)}
                            className="border border-gray-300 rounded-lg p-2.5 w-full focus:ring-2 focus:ring-blue-500 outline-none disabled:bg-gray-100 disabled:text-gray-500"
                        />
                        {isSuperAdmin && (
                            <p className="text-xs text-purple-600 mt-1">
                                The "Super Admin" role name is protected and cannot be changed.
                            </p>
                        )}
                        {errors.name && (
                            <p className="text-red-500 text-sm mt-1">{errors.name}</p>
                        )}
                    </div>

                    <div>
                        <h3 className="font-semibold text-gray-700 mb-3">
                            Permissions
                        </h3>
                        <div className="grid grid-cols-2 md:grid-cols-3 gap-3">
                            {permissions.map((permission) => (
                                <label
                                    key={permission.id}
                                    className="flex items-center gap-2 border border-gray-200 p-3 rounded-lg hover:bg-gray-50 cursor-pointer transition text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={data.permissions.includes(permission.name)}
                                        onChange={() => handlePermission(permission.name)}
                                        className="rounded text-blue-600 focus:ring-blue-500"
                                    />
                                    {permission.name}
                                </label>
                            ))}
                        </div>
                    </div>

                    <div className="flex items-center gap-3 pt-4 border-t">
                        <button
                            type="submit"
                            disabled={processing}
                            className="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition disabled:opacity-50"
                        >
                            {processing ? 'Updating...' : 'Update Role'}
                        </button>

                        <Link
                            href="/roles"
                            className="bg-gray-100 hover:bg-gray-200 text-gray-700 px-5 py-2.5 rounded-lg font-medium transition"
                        >
                            Cancel
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}

Edit.layout = {
    breadcrumbs: [
        {
            title: 'Roles',
            href: '/roles',
        },
        {
            title: 'Edit Role',
            href: '#',
        },
    ],
};
