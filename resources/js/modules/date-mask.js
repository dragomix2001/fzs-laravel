const formatDigits = (input, separators, length) => {
    let digits = input.value.replace(/\D/g, '').slice(0, length);

    if (separators === '.') {
        if (digits.length > 0 && Number(digits[0]) > 3) digits = digits.slice(1);
        if (digits.length > 2 && Number(digits[2]) > 1) digits = digits.slice(0, 2) + digits.slice(3);
        if (digits.length > 3 && digits[2] === '1' && Number(digits[3]) > 2) digits = digits.slice(0, 3) + digits.slice(4);
    } else {
        if (digits.length > 0 && Number(digits[0]) > 2) digits = digits.slice(1);
        if (digits.length > 1 && digits[0] === '2' && Number(digits[1]) > 3) digits = digits.slice(0, 1) + digits.slice(2);
        if (digits.length > 2 && Number(digits[2]) > 5) digits = digits.slice(0, 2) + digits.slice(3);
    }

    const groups = separators === '.' ? [2, 2, 4] : [2, 2];
    let output = '';
    let offset = 0;
    groups.forEach((groupLength, index) => {
        const group = digits.slice(offset, offset + groupLength);
        output += group;
        offset += groupLength;
        if (group.length === groupLength && index < groups.length - 1) output += separators;
    });

    input.value = output;
};

export function initializeDateMasks() {
    document.querySelectorAll('.dateMask').forEach((input) => {
        input.addEventListener('input', () => formatDigits(input, '.', 8));
    });

    document.querySelectorAll('.timeMask').forEach((input) => {
        input.addEventListener('input', () => formatDigits(input, ':', 4));
    });
}
