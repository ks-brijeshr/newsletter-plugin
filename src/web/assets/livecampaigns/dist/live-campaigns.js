/**
 * Shows how the sending of campaigns goes, so nobody has to reload the page.
 *
 * It asks the server every few seconds, and stops when no campaign is being sent anymore.
 */
(function() {
    const INTERVAL = 3000;

    // Without this, a page that stays open would keep the person logged in forever.
    const dontExtendSession = 1;

    let timer;

    const loadRows = async (table) => {
        const { vuetable } = table.$table.$refs;
        const { params } = vuetable.httpOptions;
        let response = null;

        try {
            // Not table.reload(), because that fades the whole table each time.
            response = await vuetable.fetch(vuetable.apiUrl, { params: { ...params, dontExtendSession } });
        } catch {
            // The connection was lost for a moment, or the person has to log in again.
        }

        if (vuetable.httpOptions.params !== params) {
            // Someone searched or opened another page of the table, so these rows are old.
            return;
        }

        if (response) {
            // Also calls onData, and so watchTable() again.
            vuetable.loadSuccess(response);
        } else {
            timer = setTimeout(() => loadRows(table), INTERVAL);
        }
    };

    window.NewsletterLiveCampaigns = {
        /** For a Craft.VueAdminTable with campaigns. Call it in onData, which runs each time the table has new rows. */
        watchTable(table, rows) {
            clearTimeout(timer);

            if (rows.some((row) => row.isSending)) {
                timer = setTimeout(() => loadRows(table), INTERVAL);
            }
        },

        /** For the page of one campaign that is being sent. */
        watchNumbers(container, campaignId, shownHtml = null) {
            setTimeout(async () => {
                try {
                    const { data } = await Craft.sendActionRequest('GET', 'newsletter-plugin/campaigns/numbers', {
                        params: { campaignId, dontExtendSession },
                    });

                    // Without a change, the button stays the same one, so a click or the focus isn't lost.
                    if (data.html !== shownHtml) {
                        container.innerHTML = data.html;
                        shownHtml = data.html;
                    }

                    if (!data.isSending) {
                        return;
                    }
                } catch (error) {
                    // Someone deleted the campaign to stop it.
                    if (error.response?.status === 404) {
                        return;
                    }
                }

                this.watchNumbers(container, campaignId, shownHtml);
            }, INTERVAL);
        },
    };
})();
