import { useEffect, useState } from 'react';

export default function UserAvatar({ user, className = '', src }) {
    const [failed, setFailed] = useState(false);
    const photo = src || user.profile_photo_url;
    useEffect(() => setFailed(false), [photo]);
    const initials = user.name.trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();

    return <span className={className}>{photo && !failed
        ? <img src={photo} alt="" onError={() => setFailed(true)} />
        : initials}</span>;
}
