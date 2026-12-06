const requiredMessages = {
    name: 'Please enter your name.',
    email: 'Please enter your email address.',
    phone_number: 'Please enter your phone number.',
    service_needed: 'Please choose a service.',
    message: 'Please tell us about your project.',
};

export function validateEnquiryField(name, value, services) {
    const text = value.trim();
    if (!text) return requiredMessages[name];
    if (name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text)) {
        return 'Please enter a valid email address.';
    }
    if (name === 'service_needed' && !services.some((service) => service.value === text)) {
        return 'Please choose a service from the list.';
    }
    const limit = name === 'message' ? 10000 : 255;
    if (text.length > limit) return `Please use ${limit} characters or fewer.`;
    return '';
}

export function validateEnquiry(form, services) {
    return Object.fromEntries(Object.entries(form)
        .map(([name, value]) => [name, validateEnquiryField(name, value, services)])
        .filter(([, error]) => error));
}
