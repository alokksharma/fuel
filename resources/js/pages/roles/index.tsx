import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { PaginatedRoles, Role } from '@/types/role';

interface Props {
    roles: PaginatedRoles | Role[];
}

export default function Index({ roles }: Props) {
    const roleList = Array.isArray(roles) ? roles : roles?.data ?? [];
    const paginationLinks = !Array.isArray(roles) && roles?.links ? roles.links : [];

    const deleteRole = (id: number, name: string) => {
        if (name === 'Super Admin') {
            alert('The Super Admin role cannot be deleted.');
            return;
        }

        if (confirm(`Are you sure you want to delete role "${name}"?`)) {
            router.delete(`/roles/${id}`);
        }
    };

    return (
        <>
            <Head title="Role Manager" />
            <div className="p-6">
                <div className="flex justify-between items-center mb-6">
                    <div>
                        <h1 className="text-2xl font-bold">Role Manager</h1>
                        <p className="text-sm text-gray-500">Manage user roles and system permissions</p>
                    </div>

                    <Link
                        href="/roles/create"
                        className="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition"
                    >
                        + Create Role
                    </Link>
                </div>

                <div className="bg-white shadow rounded-lg overflow-hidden border border-gray-200">
                    <table className="w-full border-collapse">
                        <thead className="bg-gray-50 border-b">
                            <tr>
                                <th className="p-3 text-left font-semibold text-gray-600">ID</th>
                                <th className="p-3 text-left font-semibold text-gray-600">Role Name</th>
                                <th className="p-3 text-left font-semibold text-gray-600">Permissions</th>
                                <th className="p-3 text-center font-semibold text-gray-600">Actions</th>
                            </tr>
                        </thead>

                        <tbody className="divide-y divide-gray-100">
                            {roleList.map((role) => (
                                <tr key={role.id} className="hover:bg-gray-50 transition">
                                    <td className="p-3 text-gray-500">{role.id}</td>
                                    <td className="p-3 font-semibold text-gray-800">
                                        <div className="flex items-center gap-2">
                                            {role.name}
                                            {role.name === 'Super Admin' && (
                                                <span className="bg-purple-100 text-purple-700 text-xs px-2 py-0.5 rounded-full font-medium">
                                                    Full Access
                                                </span>
                                            )}
                                        </div>
                                    </td>
                                    <td className="p-3">
                                        <div className="flex flex-wrap gap-1 max-w-xl">
                                            {role.permissions && role.permissions.length > 0 ? (
                                                role.permissions.map((p) => (
                                                    <span
                                                        key={p.id}
                                                        className="bg-gray-100 text-gray-700 text-xs px-2 py-1 rounded"
                                                    >
                                                        {p.name}
                                                    </span>
                                                ))
                                            ) : (
                                                <span className="text-gray-400 text-xs italic">No permissions assigned</span>
                                            )}
                                        </div>
                                    </td>
                                    <td className="p-3 text-center space-x-3">
                                        <Link
                                            href={`/roles/${role.id}/edit`}
                                            className="text-blue-600 hover:underline font-medium text-sm"
                                        >
                                            Edit
                                        </Link>

                                        {role.name !== 'Super Admin' && (
                                            <button
                                                onClick={() => deleteRole(role.id, role.name)}
                                                className="text-red-600 hover:underline font-medium text-sm"
                                            >
                                                Delete
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}

                            {roleList.length === 0 && (
                                <tr>
                                    <td colSpan={4} className="p-6 text-center text-gray-500">
                                        No roles found. Click "+ Create Role" to add one.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>

                    {paginationLinks.length > 0 && (
                        <div className="flex gap-2 p-4 border-t bg-gray-50">
                            {paginationLinks.map((link, index) => (
                                <button
                                    key={index}
                                    disabled={!link.url}
                                    onClick={() => link.url && router.visit(link.url)}
                                    className={`px-3 py-1.5 border rounded text-sm ${
                                        link.active
                                            ? 'bg-blue-600 text-white'
                                            : 'bg-white text-gray-700 hover:bg-gray-100'
                                    }`}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Roles',
            href: '/roles',
        },
    ],
};
