import { Combobox, ComboboxContent, ComboboxEmpty, ComboboxInput, ComboboxItem, ComboboxList } from "@/components/ui/combobox";

/** Cadastro selecionável (categoria, forma de pagamento, fonte de renda...). */
export interface Opcao {
    id: number;
    nome: string;
    parcelavel?: boolean;
}

interface Props {
    options: Opcao[];
    /** Id do cadastro selecionado, como string ("" = nenhum). */
    value: string;
    onChange: (id: string) => void;
    placeholder?: string;
    emptyText?: string;
}

/**
 * Combobox que exibe o nome do cadastro, mas lê e grava o id: o lançamento fica
 * ligado ao cadastro e acompanha uma eventual renomeação.
 */
export default function OptionCombobox({ options, value, onChange, placeholder = "Selecione...", emptyText = "Nenhum item encontrado." }: Props) {
    const selected = options.find(o => String(o.id) === value);

    return (
        <Combobox
            items={options.map(o => o.nome)}
            value={selected?.nome ?? null}
            onValueChange={nome => onChange(String(options.find(o => o.nome === nome)?.id ?? ""))}
        >
            <ComboboxInput placeholder={placeholder} className="w-full" />
            <ComboboxContent>
                <ComboboxEmpty>{emptyText}</ComboboxEmpty>
                <ComboboxList>
                    {(item: string) => <ComboboxItem key={item} value={item}>{item}</ComboboxItem>}
                </ComboboxList>
            </ComboboxContent>
        </Combobox>
    );
}
