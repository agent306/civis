import { describe, test, expect } from 'vitest';
import { maskName, maskID, maskPhone } from '@/utils/masker';

describe('masking utility', () => {
    test('masking utility produces correct output lengths', () => {
        const name = 'Ahmed Ali';
        const maskedName = maskName(name);
        expect(maskedName).toBe('A******');
        expect(maskedName.length).toBe(7);

        const id = 'A123456';
        const maskedId = maskID(id);
        expect(maskedId).toBe('A12****');
        expect(maskedId.length).toBe(7);

        const phone = '7771234';
        const maskedPhone = maskPhone(phone);
        expect(maskedPhone).toBe('777****');
        expect(maskedPhone.length).toBe(7);
    });

    test('masking handles empty strings', () => {
        expect(maskName('')).toBe('');
        expect(maskID('')).toBe('****');
        expect(maskPhone('')).toBe('****');
    });

    test('masking handles short strings', () => {
        expect(maskName('A')).toBe('A******');
        expect(maskID('AB')).toBe('****');
        expect(maskPhone('12')).toBe('****');
    });
});
