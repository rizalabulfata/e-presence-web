import React, { useState, useEffect } from 'react';
import { db } from '../../db';
import { useScanI18n } from '../../ScanLocaleContext';
import type { PersonRecord } from '../../types';

interface ManualLookupModalProps {
    isOpen: boolean;
    onClose: () => void;
    onSelectPerson: (person: PersonRecord) => void;
}

export function ManualLookupModal({ isOpen, onClose, onSelectPerson }: ManualLookupModalProps) {
    const { content } = useScanI18n();
    const [searchQuery, setSearchQuery] = useState('');
    const [results, setResults] = useState<(PersonRecord & { todayStatus?: string })[]>([]);
    const [isSearching, setIsSearching] = useState(false);

    useEffect(() => {
        if (!isOpen) {
            setSearchQuery('');
            setResults([]);
            return;
        }

        const runSearch = async () => {
            const query = searchQuery.trim().toLowerCase();
            if (!query) {
                // Show first 15 persons
                const list = await db.persons.limit(15).toArray();
                await enrichWithStatus(list);
                return;
            }

            setIsSearching(true);
            try {
                const list = await db.persons
                    .filter((p) => {
                        return (
                            p.name.toLowerCase().includes(query) ||
                            p.identifier_number.toLowerCase().includes(query) ||
                            (p.class_group_name?.toLowerCase().includes(query) ?? false)
                        );
                    })
                    .limit(25)
                    .toArray();

                await enrichWithStatus(list);
            } finally {
                setIsSearching(false);
            }
        };

        const debounce = setTimeout(runSearch, 150);
        return () => clearTimeout(debounce);
    }, [searchQuery, isOpen]);

    const enrichWithStatus = async (list: PersonRecord[]) => {
        const enriched = await Promise.all(
            list.map(async (person) => {
                const att = await db.attendance_today.get(person.id);
                return {
                    ...person,
                    todayStatus: att?.status,
                };
            })
        );
        setResults(enriched);
    };

    if (!isOpen) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div className="bg-white w-full max-w-lg rounded-3xl p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[85vh] space-y-4 animate-in fade-in zoom-in-95 duration-200">
                <div className="flex items-center justify-between">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">{content.lookupModal.title}</h2>
                        <p className="text-xs text-slate-500">{content.lookupModal.subtitle}</p>
                    </div>
                    <button
                        onClick={onClose}
                        aria-label={content.pairingModal.closeAria}
                        className="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100"
                    >
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {/* Search Input */}
                <div className="relative">
                    <input
                        type="text"
                        autoFocus
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        placeholder={content.lookupModal.searchPlaceholder}
                        aria-label={content.lookupModal.searchAriaLabel}
                        className="w-full pl-10 pr-4 py-3 rounded-2xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"
                    />
                    <svg className="w-5 h-5 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                {/* Results List */}
                <div className="flex-1 overflow-y-auto divide-y divide-slate-100 pr-1">
                    {results.map((person) => {
                        const statusBadge = person.todayStatus
                            ? person.todayStatus === 'present'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-amber-50 text-amber-700 border-amber-200'
                            : 'bg-slate-100 text-slate-500 border-slate-200';

                        return (
                            <div
                                key={person.id}
                                className="py-3 flex items-center justify-between hover:bg-slate-50 rounded-2xl px-2.5 transition-colors"
                            >
                                <div className="space-y-0.5">
                                    <div className="flex items-center space-x-2">
                                        <span className="text-sm font-bold text-slate-800">{person.name}</span>
                                        <span className="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full border">
                                            {person.class_group_name ??
                                                (person.type === 'teacher'
                                                    ? content.lookupModal.teacherRole
                                                    : person.type === 'staff'
                                                    ? content.lookupModal.staffRole
                                                    : person.type)}
                                        </span>
                                    </div>
                                    <p className="text-xs text-slate-400">
                                        {content.lookupModal.idLabel}: {person.identifier_number}
                                    </p>
                                </div>

                                <div className="flex items-center space-x-2">
                                    {person.todayStatus && (
                                        <span className={`text-[10px] font-bold uppercase px-2 py-1 rounded-full border ${statusBadge}`}>
                                            {person.todayStatus === 'present'
                                                ? content.lookupModal.statusPresent
                                                : person.todayStatus === 'late'
                                                ? content.lookupModal.statusLate
                                                : person.todayStatus}
                                        </span>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => onSelectPerson(person)}
                                        className="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-xs transition-all active:scale-95"
                                    >
                                        {content.lookupModal.markPresent}
                                    </button>
                                </div>
                            </div>
                        );
                    })}

                    {results.length === 0 && !isSearching && (
                        <div className="text-center py-10 text-xs text-slate-400">
                            {searchQuery.trim()
                                ? content.lookupModal.emptySearch(searchQuery)
                                : content.lookupModal.emptyData}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
