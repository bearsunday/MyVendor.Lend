// The demos: what bin/compile-wasm.php packs, where build.mjs puts it, and the sentences smoke.mjs looks for.
export const demos = {
    ja: {
        phar: 'app.phar',
        name: 'lend',
        title: '貸した物の記録',
        badInput: '50 文字まで',
        reset: { done: '初めの状態に戻しました', noData: '戻せませんでした', noSessions: '消しきれませんでした' },
    },
    en: {
        phar: 'app-en.phar',
        name: 'lend-en',
        title: 'Lending Log',
        badInput: 'up to 50 characters',
        reset: { done: 'back to its first state', noData: 'could not be put back', noSessions: 'could not be deleted' },
    },
};
