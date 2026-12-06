import { test } from 'node:test';
import assert from 'node:assert/strict';
import { validateEnquiry, validateEnquiryField } from '../resources/js/Support/enquiryValidation.js';

const services = [{ value: 'custom_software', label: 'Custom software' }];
const validForm = { name: 'Jane', email: 'jane@example.com', phone_number: '+254 712345678', service_needed: 'custom_software', message: 'Build a platform.' };

test('all required fields show an error when empty or cleared after touch', () => {
    for (const field of Object.keys(validForm)) {
        assert.ok(validateEnquiryField(field, '', services));
        assert.ok(validateEnquiryField(field, '   ', services));
        assert.equal(validateEnquiryField(field, validForm[field], services), '');
        assert.ok(validateEnquiryField(field, '', services));
    }
});

test('submitting empty fields reports every error and valid values clear them', () => {
    const empty = Object.fromEntries(Object.keys(validForm).map((field) => [field, '']));
    assert.deepEqual(Object.keys(validateEnquiry(empty, services)), Object.keys(validForm));
    assert.deepEqual(validateEnquiry(validForm, services), {});
});

test('invalid email, unsupported service, and long input are rejected', () => {
    assert.ok(validateEnquiryField('email', 'invalid', services));
    assert.ok(validateEnquiryField('service_needed', 'website', services));
    assert.ok(validateEnquiryField('name', 'a'.repeat(256), services));
    assert.ok(validateEnquiryField('message', 'a'.repeat(10001), services));
    assert.equal(validateEnquiryField('message', 'a'.repeat(10000), services), '');
});
