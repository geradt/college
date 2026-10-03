import { onBeforeUnmount, onMounted } from 'vue';

/**
 * Close a floating panel on a click outside `elRef` or on Escape.
 */
export function useDismiss(elRef, isOpen, close) {
    const onClick = (e) => {
        if (isOpen() && elRef.value && !elRef.value.contains(e.target)) close();
    };
    const onKey = (e) => {
        if (e.key === 'Escape' && isOpen()) close();
    };
    onMounted(() => {
        document.addEventListener('click', onClick, true);
        document.addEventListener('keydown', onKey);
    });
    onBeforeUnmount(() => {
        document.removeEventListener('click', onClick, true);
        document.removeEventListener('keydown', onKey);
    });
}
