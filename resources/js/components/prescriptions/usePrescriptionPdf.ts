import { ref } from 'vue';

/**
 * Builds the prescription PDF in the browser (no server, no network):
 * the A5 sheet is rendered to a canvas and placed on an A5 page.
 */
export function usePrescriptionPdf() {
    const busy = ref(false);

    async function build(sheet: HTMLElement, fileName: string): Promise<File> {
        busy.value = true;

        try {
            const [{ default: html2canvas }, { jsPDF }] = await Promise.all([
                import('html2canvas-pro'),
                import('jspdf'),
            ]);

            const canvas = await html2canvas(sheet, {
                scale: 3,
                backgroundColor: '#ffffff',
                useCORS: false,
                logging: false,
                // The on-screen preview may be scaled down; capture at full size.
                onclone: (doc) => {
                    doc.querySelectorAll<HTMLElement>(
                        '[data-rx-scale]',
                    ).forEach((el) => {
                        el.style.transform = 'none';
                    });
                },
            });

            const pdf = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a5',
                compress: true,
            });
            pdf.addImage(
                canvas.toDataURL('image/jpeg', 0.92),
                'JPEG',
                0,
                0,
                148,
                210,
                undefined,
                'FAST',
            );
            pdf.setProperties({ title: fileName.replace(/\.pdf$/, '') });

            return new File([pdf.output('blob')], fileName, {
                type: 'application/pdf',
            });
        } finally {
            busy.value = false;
        }
    }

    function download(file: File) {
        const url = URL.createObjectURL(file);
        const a = document.createElement('a');
        a.href = url;
        a.download = file.name;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 4000);
    }

    return { busy, build, download };
}
