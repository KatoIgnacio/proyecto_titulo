export function hasInformativeContingencyDescription(description: string | null | undefined): boolean {
    const text = description?.trim() ?? '';

    return text !== '' && text !== 'Interrupción de suministro registrada en Power On.';
}
