/**
 * The dashboard: draws the graph and keeps the numbers below it up to date.
 */
(function() {
    const INTERVAL = 3000;

    /** Craft's own graph, but for whole people: never a line at 1.5 subscribers. */
    const SubscriberGraph = Craft.charts.Area.extend({
        // Without the 1, a time without new subscribers would have no height.
        getYMaxValue() {
            return d3.scaleLinear().domain([0, Math.max(1, this.base())]).nice(4).domain()[1];
        },

        getYTickValues() {
            return d3.ticks(0, this.getYMaxValue(), 4).filter(Number.isInteger);
        },
    });

    window.NewsletterDashboard = class {
        constructor(container, isSending) {
            this.container = document.querySelector(container);
            this.numbers = this.container.querySelector('[data-numbers]');
            this.range = this.container.querySelector('[name="range"]');

            this.range.addEventListener('change', () => this.loadGraph());
            this.container.querySelector('[data-refresh]').addEventListener('click', () => {
                this.loadGraph();
                this.loadNumbers();
            });

            this.loadGraph();
            this.watch(isSending);
        }

        async loadGraph() {
            const range = this.range.value;

            try {
                const { data } = await Craft.sendActionRequest('GET', 'newsletter-plugin/dashboard/graph', {
                    params: { range },
                });

                // Someone may have chosen another time before the answer came.
                if (range === this.range.value) {
                    this.drawGraph(data);
                }
            } catch {
                Craft.cp.displayError(Craft.t('newsletter-plugin', 'Couldn’t load the graph.'));
            }
        }

        drawGraph({ unit, dataTable }) {
            this.graph ??= new SubscriberGraph(this.container.querySelector('[data-graph]'), {
                colors: ['var(--newsletter-green)'],
                // Room for half of the last date, which is centered below the last dot.
                margin: { right: 40 },
                yAxis: {
                    formatter: () => (people) => people.toLocaleString(Craft.language),
                },
            });

            const format = { day: 'numeric', month: 'short', ...(unit === 'hour' && { hour: 'numeric' }) };

            this.graph.draw(new Craft.charts.DataTable(dataTable), {
                orientation: Craft.orientation,
                xAxis: {
                    formatter: () => (date) => date.toLocaleString(Craft.language, format),
                },
            });
        }

        /** @param {Object} params Extra parameters for the request */
        async loadNumbers(params = {}) {
            clearTimeout(this.timer);

            try {
                const { data } = await Craft.sendActionRequest('GET', 'newsletter-plugin/dashboard/numbers', { params });

                this.numbers.innerHTML = data.html;
                this.watch(data.isSending);
            } catch {
                // The connection was lost for a moment, or the person has to log in again.
                this.watch(true);
            }
        }

        /** Loads the numbers again and again, but only while a campaign is being sent. */
        watch(isSending) {
            if (isSending) {
                // Without dontExtendSession, a page that stays open would keep the person logged in forever.
                this.timer = setTimeout(() => this.loadNumbers({ dontExtendSession: 1 }), INTERVAL);
            }
        }
    };
})();
