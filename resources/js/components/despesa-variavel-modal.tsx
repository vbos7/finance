import { useState, useEffect } from "react";
import { format, parse, isValid } from "date-fns";
import { ptBR } from "date-fns/locale";
import { ChevronDownIcon, CopyIcon } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Calendar } from "@/components/ui/calendar";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Combobox, ComboboxContent, ComboboxEmpty, ComboboxInput, ComboboxItem, ComboboxList } from "@/components/ui/combobox";
import { Spinner } from "@/components/ui/spinner";
import CurrencyInput from "@/components/currency-input";
import OptionCombobox, { type Opcao } from "@/components/option-combobox";

export interface DespesaFormData {
    descricao: string;
    categoriaId: string;
    valor: string;
    data: string;
    formaId: string;
    balanco: string;
    parcelas: string;
    dataLimite: string;
}

interface Props {
    open: boolean;
    onClose: () => void;
    onSubmit: (data: DespesaFormData) => void;
    initialData?: DespesaFormData;
    copyData?: DespesaFormData;
    onDelete?: () => void;
    onCopy?: () => void;
    categorias: Opcao[];
    formas: Opcao[];
    loading?: boolean;
}

const PARCELAS = ["1x", "2x", "3x", "4x", "5x", "6x", "7x", "8x", "9x", "10x", "11x", "12x"];

const MESES = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho", "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];

const empty: DespesaFormData = { descricao: "", categoriaId: "", valor: "", data: "", formaId: "", balanco: "", parcelas: "1", dataLimite: "" };

const inputCls = "w-full h-9 px-3 rounded-md border border-zinc-200 text-sm text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-zinc-950/10 focus:border-zinc-400 bg-white";

const toDate = (s: string): Date | undefined => {
    if (!s) return undefined;
    const d = parse(s, "dd/MM/yyyy", new Date());
    return isValid(d) ? d : undefined;
};
const toStr = (d: Date | undefined): string => d ? format(d, "dd/MM/yyyy") : "";

function balancoFromDate(dateStr: string): string {
    const d = parse(dateStr, "dd/MM/yyyy", new Date());
    if (!isValid(d)) return "";
    const mm = String(d.getMonth() + 1).padStart(2, "0");
    return `${mm}/${d.getFullYear()}`;
}

function balancoLabel(value: string): string {
    if (!value) return "";
    const [mm, yyyy] = value.split("/");
    const idx = parseInt(mm, 10) - 1;
    if (idx < 0 || idx > 11) return value;
    return `${MESES[idx]} ${yyyy}`;
}

function balancoToDate(value: string): Date | undefined {
    if (!value) return undefined;
    const d = parse(value, "MM/yyyy", new Date());
    return isValid(d) ? d : undefined;
}

function dateToBalanco(d: Date | undefined): string {
    if (!d) return "";
    const mm = String(d.getMonth() + 1).padStart(2, "0");
    return `${mm}/${d.getFullYear()}`;
}

export default function DespesaVariavelModal({ open, onClose, onSubmit, initialData, copyData, onDelete, onCopy, categorias, formas, loading }: Props) {
    const [form, setForm] = useState<DespesaFormData>(empty);
    const sf = (k: keyof DespesaFormData, v: string) => setForm(p => ({ ...p, [k]: v }));
    const editing = !!initialData;
    const [popData, setPopData] = useState(false);
    const [popBalanco, setPopBalanco] = useState(false);
    const [popDataLimite, setPopDataLimite] = useState(false);

    // "Parcelável" é configurado em cada forma de pagamento
    const isParcelavel = !!formas.find(f => String(f.id) === form.formaId)?.parcelavel;
    const isAssinatura = (categorias.find(c => String(c.id) === form.categoriaId)?.nome ?? "").toLowerCase().includes("assinatura");
    const showParcelas = isParcelavel && !editing && !isAssinatura;
    const showDataLimite = isAssinatura && !editing;

    useEffect(() => {
        if (open) {
            // Nova despesa ou cópia: o balanço começa no mês atual; edição mantém o original
            const init = initialData ?? { ...(copyData ?? empty), balanco: dateToBalanco(new Date()) };
            setForm({ ...init, parcelas: init.parcelas || "1" });
        }
    }, [open]);

    // Auto-set balanço when data changes (only if balanço is empty or matches previous auto-set)
    useEffect(() => {
        if (form.data && !editing) {
            const auto = balancoFromDate(form.data);
            if (auto && !form.balanco) {
                sf("balanco", auto);
            }
        }
    }, [form.data]);

    // Reset parcelas when forma changes to one that does not allow installments
    useEffect(() => {
        if (!isParcelavel) {
            sf("parcelas", "1");
        }
    }, [form.formaId]);

    // Reset dataLimite when categoria changes away from assinatura
    useEffect(() => {
        if (!isAssinatura) {
            sf("dataLimite", "");
        }
    }, [form.categoriaId]);

    const handleClose = () => { if (loading) return; setForm(empty); onClose(); };

    const handleSubmit = () => {
        if (!form.descricao || !form.categoriaId || !form.valor || !form.balanco) return;
        onSubmit(form);
    };

    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center" style={{ animation: "fi .15s ease" }}>
            <div className="absolute inset-0 bg-black/40 backdrop-blur-sm" onClick={handleClose} />
            <div className="relative bg-white rounded-xl shadow-2xl border border-zinc-200 w-full max-w-lg mx-4" style={{ animation: "si .2s ease" }}>
                <div className="flex items-center justify-between px-6 py-4 border-b border-zinc-100">
                    <h3 className="text-base font-semibold text-zinc-900">{editing ? "Editar Despesa Variável" : "Nova Despesa Variável"}</h3>
                    <button onClick={handleClose} disabled={loading} className="p-1.5 rounded-md hover:bg-zinc-100 text-zinc-400 hover:text-zinc-600 transition-colors disabled:opacity-50">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><path d="M18 6L6 18M6 6l12 12" /></svg>
                    </button>
                </div>
                <form onSubmit={e => { e.preventDefault(); handleSubmit(); }} className="px-6 py-5 space-y-4">
                    <div className="space-y-1.5">
                        <label className="block text-sm font-medium text-zinc-700">Descrição</label>
                        <input placeholder="Ex: Uber, Farmácia..." value={form.descricao} onChange={e => sf("descricao", e.target.value)} className={inputCls} />
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div className="space-y-1.5">
                            <label className="block text-sm font-medium text-zinc-700">Categoria</label>
                            <OptionCombobox options={categorias} value={form.categoriaId} onChange={v => sf("categoriaId", v)} emptyText="Nenhuma categoria cadastrada." />
                        </div>
                        <div className="space-y-1.5">
                            <label className="block text-sm font-medium text-zinc-700">Valor (R$)</label>
                            <CurrencyInput value={form.valor} onChange={v => sf("valor", v)} className={inputCls} />
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div className="space-y-1.5">
                            <label className="block text-sm font-medium text-zinc-700">Data</label>
                            <Popover open={popData} onOpenChange={setPopData}>
                                <PopoverTrigger asChild>
                                    <Button variant="outline" data-empty={!form.data} className="w-full h-9 justify-between text-left font-normal text-sm data-[empty=true]:text-muted-foreground">
                                        {form.data || <span>dd/mm/aaaa</span>}
                                        <ChevronDownIcon className="size-4 opacity-50" />
                                    </Button>
                                </PopoverTrigger>
                                <PopoverContent className="w-auto p-0" align="start">
                                    <Calendar
                                        mode="single"
                                        selected={toDate(form.data)}
                                        onSelect={d => { sf("data", toStr(d)); setPopData(false); }}
                                        defaultMonth={toDate(form.data)}
                                        locale={ptBR}
                                        captionLayout="dropdown"
                                    />
                                </PopoverContent>
                            </Popover>
                        </div>
                        <div className="space-y-1.5">
                            <label className="block text-sm font-medium text-zinc-700">Forma de Pagamento</label>
                            <OptionCombobox options={formas} value={form.formaId} onChange={v => sf("formaId", v)} emptyText="Nenhuma forma de pagamento cadastrada." />
                        </div>
                    </div>
                    <div className={`grid gap-3 ${showParcelas || showDataLimite ? "grid-cols-2" : "grid-cols-1"}`}>
                        <div className="space-y-1.5">
                            <label className="block text-sm font-medium text-zinc-700">Balanço (mês)</label>
                            <Popover open={popBalanco} onOpenChange={setPopBalanco}>
                                <PopoverTrigger asChild>
                                    <Button variant="outline" data-empty={!form.balanco} className="w-full h-9 justify-between text-left font-normal text-sm data-[empty=true]:text-muted-foreground">
                                        {form.balanco ? balancoLabel(form.balanco) : <span>Selecione o mês...</span>}
                                        <ChevronDownIcon className="size-4 opacity-50" />
                                    </Button>
                                </PopoverTrigger>
                                <PopoverContent className="w-auto p-0" align="start">
                                    <Calendar
                                        mode="single"
                                        selected={balancoToDate(form.balanco)}
                                        onSelect={d => { sf("balanco", dateToBalanco(d)); setPopBalanco(false); }}
                                        defaultMonth={balancoToDate(form.balanco)}
                                        locale={ptBR}
                                        captionLayout="dropdown"
                                    />
                                </PopoverContent>
                            </Popover>
                        </div>
                        {showParcelas && (
                            <div className="space-y-1.5">
                                <label className="block text-sm font-medium text-zinc-700">Parcelas</label>
                                <Combobox items={PARCELAS} value={`${form.parcelas}x`} onValueChange={val => sf("parcelas", val ? val.replace("x", "") : "1")}>
                                    <ComboboxInput placeholder="1x" className="w-full" />
                                    <ComboboxContent>
                                        <ComboboxEmpty>Nenhum item encontrado.</ComboboxEmpty>
                                        <ComboboxList>
                                            {item => <ComboboxItem key={item} value={item}>{item}</ComboboxItem>}
                                        </ComboboxList>
                                    </ComboboxContent>
                                </Combobox>
                            </div>
                        )}
                        {showDataLimite && (
                            <div className="space-y-1.5">
                                <label className="block text-sm font-medium text-zinc-700">Data Limite</label>
                                <Popover open={popDataLimite} onOpenChange={setPopDataLimite}>
                                    <PopoverTrigger asChild>
                                        <Button variant="outline" data-empty={!form.dataLimite} className="w-full h-9 justify-between text-left font-normal text-sm data-[empty=true]:text-muted-foreground">
                                            {form.dataLimite ? balancoLabel(form.dataLimite) : <span>Selecione o mês...</span>}
                                            <ChevronDownIcon className="size-4 opacity-50" />
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-auto p-0" align="start">
                                        <Calendar
                                            mode="single"
                                            selected={balancoToDate(form.dataLimite)}
                                            onSelect={d => { sf("dataLimite", dateToBalanco(d)); setPopDataLimite(false); }}
                                            defaultMonth={balancoToDate(form.dataLimite)}
                                            locale={ptBR}
                                            captionLayout="dropdown"
                                        />
                                    </PopoverContent>
                                </Popover>
                            </div>
                        )}
                    </div>
                    <div className="pt-1 flex gap-3">
                        {editing && onDelete && (
                            <button type="button" onClick={onDelete} disabled={loading} className="h-10 px-4 rounded-md border border-red-200 text-red-600 text-sm font-medium hover:bg-red-50 active:bg-red-100 transition-colors disabled:opacity-50">
                                Excluir
                            </button>
                        )}
                        {editing && onCopy && (
                            <button type="button" onClick={onCopy} disabled={loading} className="h-10 px-4 rounded-md border border-zinc-200 text-zinc-700 text-sm font-medium hover:bg-zinc-50 active:bg-zinc-100 transition-colors disabled:opacity-50 inline-flex items-center gap-1.5">
                                <CopyIcon className="size-4" /> Copiar
                            </button>
                        )}
                        <button type="submit" disabled={loading} className="flex-1 h-10 rounded-md bg-zinc-900 text-white text-sm font-medium hover:bg-zinc-800 active:bg-zinc-700 transition-colors disabled:opacity-50 flex items-center justify-center gap-2">
                            {loading ? <><Spinner className="size-4" />{editing ? " Salvando..." : " Adicionando..."}</> : editing ? "Salvar" : "Adicionar Despesa"}
                        </button>
                    </div>
                </form>
            </div>
            <style>{`@keyframes fi{from{opacity:0}to{opacity:1}}@keyframes si{from{opacity:0;transform:scale(.96) translateY(8px)}to{opacity:1;transform:scale(1) translateY(0)}}`}</style>
        </div>
    );
}
