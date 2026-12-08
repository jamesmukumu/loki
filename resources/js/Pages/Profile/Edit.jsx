import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfilePhotoForm from './Partials/UpdateProfilePhotoForm';

export default function Edit({ mustVerifyEmail, status }) {
    return <AuthenticatedLayout title="Profile" subtitle="A few personal details. A workspace that feels like yours."><Head title="Profile" /><div className="profile-grid"><aside className="workspace-panel profile-summary"><UpdateProfilePhotoForm /></aside><div className="profile-forms"><div className="workspace-panel profile-form"><UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} /></div><div className="workspace-panel profile-form"><UpdatePasswordForm /></div></div></div></AuthenticatedLayout>;
}
