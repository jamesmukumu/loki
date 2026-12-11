import { useEffect, useRef, useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import UserAvatar from '@/Components/UserAvatar';

export default function UpdateProfilePhotoForm() {
    const user = usePage().props.auth.user;
    const input = useRef(null);
    const [preview, setPreview] = useState(null);
    const { data, setData, post, processing, progress, errors, setError, clearErrors, reset } = useForm({ profile_photo: null });

    useEffect(() => {
        if (!data.profile_photo) { setPreview(null); return; }
        const url = URL.createObjectURL(data.profile_photo);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [data.profile_photo]);

    function selectPhoto(event) {
        const file = event.target.files?.[0];
        clearErrors('profile_photo');
        setData('profile_photo', null);
        if (!file) return;
        // The browser may not know the MIME type; Laravel validates the file contents.
        if (!/\.(jpe?g|png)$/i.test(file.name)) {
            setError('profile_photo', 'Choose a JPG or PNG image.');
            event.target.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            setError('profile_photo', 'The profile picture must not be larger than 2 MB.');
            event.target.value = '';
            return;
        }
        setData('profile_photo', file);
    }

    function submit(event) {
        event.preventDefault();
        post(route('profile.photo.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                if (input.current) input.current.value = '';
            },
        });
    }

    return <form className="profile-photo-form" onSubmit={submit}>
        <UserAvatar user={user} src={preview} className="profile-avatar" />
        <h2>{user.name}</h2>
        <p>{user.email}</p>
        <label htmlFor="profile-photo" className="workspace-eyebrow">PROFILE PICTURE</label>
        <p id="profile-photo-help" className="photo-help">JPG or PNG, up to 2 MB.</p>
        <input ref={input} id="profile-photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" disabled={processing} onChange={selectPhoto} aria-describedby={'profile-photo-help' + (errors.profile_photo ? ' profile-photo-error' : '')} aria-invalid={Boolean(errors.profile_photo)} />
        {errors.profile_photo && <div id="profile-photo-error" className="field-error" role="alert">{errors.profile_photo}</div>}
        {progress && processing && <div className="photo-progress" role="status"><progress max="100" value={progress.percentage} aria-label="Profile picture upload progress" /><span>{progress.percentage}% uploaded</span></div>}
        <button type="submit" className="workspace-button" disabled={!data.profile_photo || processing}><i className={processing ? 'pi pi-spinner pi-spin' : 'pi pi-upload'} aria-hidden="true" />{processing ? 'Uploading…' : 'Save picture'}</button>
    </form>;
}
