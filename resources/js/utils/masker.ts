export function maskName(val: string): string {
    if (!val || val.length === 0) return '';
    return val.charAt(0) + '******';
}

export function maskID(val: string): string {
    if (!val || val.length < 3) return '****';
    return val.substring(0, 3) + '****';
}

export function maskPhone(val: string): string {
    if (!val || val.length < 3) return '****';
    return val.substring(0, 3) + '****';
}
