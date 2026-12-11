import Modal from '@/Components/Modal';
import { DialogTitle, Description } from '@headlessui/react';
import { Link } from '@inertiajs/react';

export default function ContactSetupModal({ show }) {
    return <Modal show={show} closeable={false} maxWidth="lg">
        <div className="contact-setup-modal">
            <p className="workspace-eyebrow">ONE LAST DETAIL</p>
            <DialogTitle as="h2">Let your clients reach you</DialogTitle>
            <Description>Add your company’s contact details so visitors know where to find you and how to get in touch.</Description>
            <Link href={route('contacts.index')} className="workspace-button" data-autofocus>Set up contact details <i className="pi pi-arrow-right" aria-hidden="true" /></Link>
        </div>
    </Modal>;
}
