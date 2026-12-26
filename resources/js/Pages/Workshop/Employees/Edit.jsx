import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { Head } from '@inertiajs/react';
import EmployeeForm from './Partials/EmployeeForm';

export default function Edit({ employee, departments, users }) {
    const { t } = useTranslation();

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {t('Edit employee')} <span className="font-mono">{employee.code}</span>
                </h2>
            }
        >
            <Head title={t('Edit employee')} />

            <div className="py-8">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <EmployeeForm mode="edit" employee={employee} departments={departments} users={users} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
