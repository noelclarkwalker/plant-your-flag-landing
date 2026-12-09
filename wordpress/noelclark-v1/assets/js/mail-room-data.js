/**
 * Mail Room artifact registry.
 * Transcriptions are supplied editorially — preserve historical spelling exactly.
 * When transcription is null, browse metadata still renders; reading is unavailable.
 *
 * Data fields (WordPress-ready):
 * - id, from, to, date, transcription, excerpt, excerptLabel
 * - tags (thematic), searchText (editorial index — not displayed)
 * - presentation: historical-paper | digital-message | contemporary-letter
 * - provenance: documented-historical | constructed-creative | authored-noel | visitor-submission
 * - placement, group (optional), threadId (optional), afterLetter, psConnection
 *
 * Envelope editorial fields (optional; do not invent values):
 * - editorialTitle: public-facing envelope title when distinct from from→to
 * - editorialSummary: manually authored concise envelope description
 * Existing `excerpt: true` only marks a truncated transcription — it is not a summary.
 * Until those fields are populated, envelopes show from→to + date and remain openable.
 *
 * Thread fields (WordPress-ready):
 * - MAIL_ROOM_THREADS registry: id, title, memberOrder (optional editorial sequence)
 * - artifact.threadId: explicit assignment to a registry thread (never inferred)
 *
 * Seed content: artifacts may be removed or replaced before launch.
 * Browse/search/tags derive entirely from this array.
 */

window.MAIL_ROOM_THREADS = {
  "spotswood-rice-1864": {
    id: "spotswood-rice-1864",
    title: "Spotswood Rice, 3 September 1864",
    memberOrder: ["spotswood-rice-children-1864", "spotswood-rice-diggs-1864"],
  },
  "beethoven-immortal-beloved-1812": {
    id: "beethoven-immortal-beloved-1812",
    title: "Beethoven to the Immortal Beloved, July 1812",
    memberOrder: [
      "beethoven-immortal-beloved-1812-07-06a",
      "beethoven-immortal-beloved-1812-07-06b",
      "beethoven-immortal-beloved-1812-07-07",
    ],
  },
};

window.MAIL_ROOM_ARTIFACTS = [
  {
    id: "keats-brawne-1819-07-03",
    from: "John Keats",
    to: "Fanny Brawne",
    date: "3 July 1819",
    excerpt: true,
    placement: "a",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["love", "memory"],
    searchText: "Keats Fanny Brawne cottage coast 1819",
    transcription: "My dearest Lady…\n\nI am now at a very pleasant Cottage window, looking onto a beautiful hilly country, with a glimpse of the sea; the morning is very fine. I do not know how elastic my spirit might be, what pleasure I might have in living here and breathing and wandering as free as a stag about this beautiful Coast if the remembrance of you did not weigh so upon me. I have never known any unalloy’d Happiness for many days together: the death or sickness of some one has always spoilt my hours—and now when none such troubles oppress me, it is you must confess very hard that another sort of pain should haunt me. Ask yourself my love whether you are not very cruel to have so entrammelled me, so destroyed my freedom. Will you confess this in the Letter you must write immediately and do all you can to console me in it—make it rich as a draught of poppies to intoxicate me—write the softest words and kiss them that I may at least touch my lips where yours have been. For myself I know not how to express my devotion to so fair a form: I want a brighter word than bright, a fairer word than fair. I almost wish we were butterflies and liv’d but three summer days—three such days with you I could fill with more delight than fifty common years could ever contain.\n\n[…]\n\nfrom seeing you again tomorrow for the delight of one embrace. But no—I must live upon hope and Chance. In case of the worst that can happen, I shall still love you—but what hatred shall I have for another!",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "jourdon-anderson-1865",
    from: "Jourdon Anderson",
    to: "Col. P. H. Anderson",
    date: "7 Aug 1865",
    excerpt: false,
    placement: "f",
    presentation: "historical-paper",
    tags: ["freedom", "justice", "family", "slavery", "memory"],
    searchText: "Jourdon Anderson Colonel wages Dayton Ohio old master Tennessee Milly Jane 1865",
    transcription: "Dayton, Ohio, August 7, 1865.\n\nTo my old Master, Colonel P. H. Anderson, Big Spring, Tennessee.\n\nSir: I got your letter, and was glad to find that you had not forgotten Jourdon, and that you wanted me to come back and live with you again, promising to do better for me than anybody else can. I have often felt uneasy about you. I thought the Yankees would have hung you long before this, for harboring Rebs they found at your house. Although you shot at me twice before I let you, I did not want to hear of your being hurt, and am glad you are still living. It would do me good to go back to the dear old home again, and see Miss Mary and Miss Martha and Allen, Esther, Green, and Lee. Give my love to them all.\n\nI want to know particularly what the good chance is you propose to give me. I am doing tolerably well here. I get twenty-five dollars a month, with victuals and clothing; have a comfortable home for Mandy,—the folks call her Mrs. Anderson,—and the children—Milly, Jane, and Grundy—go to school and are learning well. The teacher says Grundy has a head for a preacher. They go to Sunday school, and Mandy and me attend church regularly. We are kindly treated.\n\nAs to my freedom, which you say I can have, there is nothing to be gained on that score, as I got my free papers in 1864. Mandy says she would be afraid to go back without some proof that you were disposed to treat us justly and kindly; and we have concluded to test your sincerity by asking you to send us our wages for the time we served you. I served you faithfully for thirty-two years, and Mandy twenty years. At twenty-five dollars a month for me, and two dollars a week for Mandy, our earnings would amount to eleven thousand six hundred and eighty dollars. Add to this the interest for the time our wages have been kept back, and deduct what you paid for our clothing, and three doctor's visits to me, and pulling a tooth for Mandy, and the balance will show what we are in justice entitled to. Please send the money by Adams's Express, in care of V. Winters, Esq., Dayton, Ohio.\n\nIn answering this letter, please state if there would be any safety for my Milly and Jane, who are now grown up, and both good-looking girls. You know how it was with poor Matilda and Catherine. I would rather stay here and starve—and die, if it come to that—than have my girls brought to shame by the violence and wickedness of their young masters. You will also please state if there has been any schools opened for the colored children in your neighborhood. The great desire of my life now is to give my children an education, and have them form virtuous habits.\n\nSay howdy to George Carter, and thank him for taking the pistol from you when you were shooting at me.\n\nFrom your old servant,\n\nJourdon Anderson",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "a-lena-2026",
    from: "A.",
    to: "Lena",
    date: "2026",
    excerpt: false,
    placement: "h",
    presentation: "contemporary-letter",
    provenance: "constructed-creative",
    tags: ["love", "memory"],
    searchText: "A Lena friendship estrangement unsent letter memory 2026",
    transcription: "I saw that ridiculous ceramic strawberry at HomeGoods today and took a picture of it because you would have hated it.\n\nI had my thumb over your name before I remembered we don’t do that anymore.\n\nThat’s the strangest part of not being friends with you. I’m not devastated that you aren’t in my life. But it is different.\n\nI don’t know if I miss us or if I miss having someone who already knew the backstory.\n\nI’m not sending this because I don’t think either of us needs to reopen anything.\n\nBut I needed somewhere to put down what I WAS feeling.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "beethoven-immortal-beloved-1812-07-06a",
    from: "Ludwig van Beethoven",
    to: "Immortal Beloved",
    date: "6 July 1812",
    excerpt: true,
    placement: "b",
    presentation: "historical-paper",
    provenance: "documented-historical",
    group: "beethoven-immortal-beloved-1812",
    threadId: "beethoven-immortal-beloved-1812",
    tags: ["love", "music"],
    searchText: "Beethoven Immortal Beloved Teplitz journey 1812",
    transcription: "MY ANGEL! MY ALL! MY SECOND SELF!\n\nMy journey was terrible. I did not arrive here till four o’clock yesterday morning, as no horses were to be had. The drivers chose another route; but what a dreadful one it was! At the last stage I was warned not to travel through the night, and to beware of a certain wood, but this only incited me to go forward, and I was wrong. The carriage broke down, owing to the execrable roads, mere deep rough country lanes, and had it not been for the postilions I must have been left by the wayside. Esterhazy, travelling the usual road, had the same fate with eight horses, whereas I had only four. Still I felt a certain degree of pleasure, which I invariably do when I have happily surmounted any difficulty.\n\n[…]\n\nThe gods must ordain what is further to be and shall be!\n\n[…]\n\nYour faithful\nLUDWIG.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "elinore-rupert-coney-1909-05-24",
    from: "Elinore Rupert",
    to: "Mrs. Coney",
    date: "24 May 1909",
    year: 1909,
    /* Decorative postage only — not an authentic historical postal artifact.
       postalOrigin = documented US mailing jurisdiction for this published letter series
       (Letters of a Woman Homesteader), distinct from Wyoming place of authorship. */
    postalOrigin: "US",
    excerpt: true,
    placement: "c",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["family", "memory"],
    searchText: "Elinore Rupert Coney Denver baby imagination 1909",
    transcription: "Dear, dear Mrs. Coney,—\n\n[…]\n\nIn Denver I was afraid my baby would grow up devoid of imagination. Like all the kindergartners, she depended upon others to amuse her. I was very sorry about it, for my castles in Spain have been real homes to me. But there is no fear. She has a block of wood she found in the blacksmith shop which she calls her “dear baby.” A spoke out of a wagon wheel is “little Margaret,” and a barrel-stave is “bad little Johnny.”\n\nWell, I must quit writing before you vote me a nuisance. With lots of love to you,\n\nYour sincere friend,\nElinore Rupert.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "napoleon-josephine-1796-01",
    from: "Napoleon Bonaparte",
    to: "Joséphine",
    date: "1796",
    excerpt: false,
    placement: "d",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["love"],
    searchText: "Napoleon Josephine Beauharnais 1796 morning",
    transcription: "Seven o’clock in the morning.\n\nMy waking thoughts are all of thee. Your portrait and the remembrance of last night’s delirium have robbed my senses of repose. Sweet and incomparable Josephine, what an extraordinary influence you have over my heart. Are you vexed? do I see you sad? are you ill at ease? My soul is broken with grief, and there is no rest for your lover. But is there more for me when, delivering ourselves up to the deep feelings which master me, I breathe out upon your lips, upon your heart, a flame which burns me up–ah, it was this past night I realised that your portrait was not you. You start at noon; I shall see you in three hours. Meanwhile, mio dolce amor, accept a thousand kisses, but give me none, for they fire my blood.\n\nN. B.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "beethoven-ries",
    from: "Ludwig van Beethoven",
    to: "Ferdinand Ries",
    date: "Undated",
    excerpt: false,
    placement: "e",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["music"],
    searchText: "Beethoven Ries signs notes amato bene",
    transcription: "DEAR RIES,–\n\nThe signs are wrongly marked, and many of the notes misplaced; so be careful! or your labor will be vain. Ch’ a detto l’ amato bene?",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "ballou-sarah-1861-07-14",
    from: "Sullivan Ballou",
    to: "Sarah Ballou",
    date: "14 Jul 1861",
    excerpt: false,
    placement: "f",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["family", "love", "civil-war", "faith"],
    searchText: "Sullivan Ballou Sarah Washington Civil War 1861",
    transcription: "My Very Dear Wife:\n\nThe indications are very strong that we shall move in a few days – perhaps tomorrow. Lest I should not be able to write you again, I feel impelled to write lines that may fall under your eye when I shall be no more.\n\nOur movement may be one of a few days duration and full of pleasure – and it may be one of severe conflict and death to me. Not my will, but thine O God, be done. If it is necessary that I should fall on the battlefield for my country, I am ready. I have no misgivings about, or lack of confidence in, the cause in which I am engaged, and my courage does not halt or falter. I know how strongly American Civilization now leans upon the triumph of the Government, and how great a debt we owe to those who went before us through the blood and suffering of the Revolution. And I am willing – perfectly willing – to lay down all my joys in this life, to help maintain this Government, and to pay that debt.\n\nBut, my dear wife, when I know that with my own joys I lay down nearly all of yours, and replace them in this life with cares and sorrows – when, after having eaten for long years the bitter fruit of orphanage myself, I must offer it as their only sustenance to my dear little children – is it weak or dishonorable, while the banner of my purpose floats calmly and proudly in the breeze, that my unbounded love for you, my darling wife and children, should struggle in fierce, though useless, contest with my love of country?\n\nI cannot describe to you my feelings on this calm summer night, when two thousand men are sleeping around me, many of them enjoying the last, perhaps, before that of death – and I, suspicious that Death is creeping behind me with his fatal dart, am communing with God, my country, and thee.\n\nI have sought most closely and diligently, and often in my breast, for a wrong motive in thus hazarding the happiness of those I loved and I could not find one. A pure love of my country and of the principles I have often advocated before the people and “the name of honor that I love more than I fear death” have called upon me, and I have obeyed.\n\nSarah, my love for you is deathless, it seems to bind me to you with mighty cables that nothing but Omnipotence could break; and yet my love of Country comes over me like a strong wind and bears me irresistibly on with all these chains to the battlefield.\n\nThe memories of the blissful moments I have spent with you come creeping over me, and I feel most gratified to God and to you that I have enjoyed them so long. And hard it is for me to give them up and burn to ashes the hopes of future years, when God willing, we might still have lived and loved together, and seen our sons grow up to honorable manhood around us. I have, I know, but few and small claims upon Divine Providence, but something whispers to me – perhaps it is the wafted prayer of my little Edgar – that I shall return to my loved ones unharmed. If I do not, my dear Sarah, never forget how much I love you, and when my last breath escapes me on the battlefield, it will whisper your name.\n\nForgive my many faults, and the many pains I have caused you. How thoughtless and foolish I have oftentimes been! How gladly would I wash out with my tears every little spot upon your happiness, and struggle with all the misfortune of this world, to shield you and my children from harm. But I cannot. I must watch you from the spirit land and hover near you, while you buffet the storms with your precious little freight, and wait with sad patience till we meet to part no more.\n\nBut, O Sarah! If the dead can come back to this earth and flit unseen around those they loved, I shall always be near you; in the garish day and in the darkest night – amidst your happiest scenes and gloomiest hours – always, always; and if there be a soft breeze upon your cheek, it shall be my breath; or the cool air fans your throbbing temple, it shall be my spirit passing by.\n\nSarah, do not mourn me dead; think I am gone and wait for thee, for we shall meet again.\n\nAs for my little boys, they will grow as I have done, and never know a father’s love and care. Little Willie is too young to remember me long, and my blue-eyed Edgar will keep my frolics with him among the dimmest memories of his childhood. Sarah, I have unlimited confidence in your maternal care and your development of their characters. Tell my two mothers his and hers I call God’s blessing upon them.\n\nO Sarah, I wait for you there! Come to me, and lead thither my children.\n\nSullivan",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "d-mom-2025",
    from: "D.",
    to: "Mom",
    date: "2025",
    excerpt: false,
    placement: "i",
    presentation: "contemporary-letter",
    provenance: "constructed-creative",
    tags: ["family", "love"],
    searchText: "D Mom mother grocery store questions family love 2025",
    transcription: "I called you from the grocery store today to ask how long chicken lasts in the refrigerator.\n\nI knew I could Google it.\n\nI called you anyway.\n\nI think there are probably a hundred questions I ask you that I already know the answer to.\n\nHow long do I cook this?\n\nDo you think she needs a jacket?\n\nDoes this sound rude?\n\nWhat did you put in the macaroni?\n\nI used to think becoming an adult meant eventually not needing to ask your mother things.\n\nNow I think sometimes the question is just an excuse to hear your mother answer.\n\nSo if I call you next week and ask something I could have just asked the new ai thing or Googled, just answer me.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "jerrine-rupert-coney-1913-02-26",
    from: "Jerrine Rupert",
    to: "Mrs. Coney",
    date: "26 February 1913",
    year: 1913,
    /* Decorative postage only — not an authentic historical postal artifact.
       Same published US mailed-letter series as Elinore Rupert/Stewart ↔ Mrs. Coney. */
    postalOrigin: "US",
    excerpt: true,
    placement: "g",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["family", "memory"],
    searchText: "Jerrine Rupert Coney Calvin book 1913",
    transcription: "Dear Mrs. Coney,—\n\n[…]\n\nMy brother Calvin is very sweet. God had to give him to us because he squealed so much he sturbed the angels. We are not angels so he Dont sturb us.\n\nI thank you for my good little book. and I love you for it too.\n\nvery speakfully,\n\nJerrine Rupert.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "beethoven-immortal-beloved-1812-07-06b",
    from: "Ludwig van Beethoven",
    to: "Immortal Beloved",
    date: "6 July 1812",
    excerpt: true,
    placement: "h",
    presentation: "historical-paper",
    provenance: "documented-historical",
    group: "beethoven-immortal-beloved-1812",
    threadId: "beethoven-immortal-beloved-1812",
    tags: ["love", "music"],
    searchText: "Beethoven Immortal Beloved servility humanity 1812",
    transcription: "[…]\n\nThe servility of man towards his fellow-man pains me, and when I regard myself as a component part of the universe, what am I, what is he who is called the greatest?–and yet herein are displayed the godlike feelings of humanity!\n\n[…]",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "beethoven-immortal-beloved-1812-07-07",
    from: "Ludwig van Beethoven",
    to: "Immortal Beloved",
    date: "7 July 1812",
    excerpt: true,
    placement: "i",
    presentation: "historical-paper",
    provenance: "documented-historical",
    group: "beethoven-immortal-beloved-1812",
    threadId: "beethoven-immortal-beloved-1812",
    tags: ["love", "music"],
    searchText: "Beethoven Immortal Beloved farewell ever thine 1812",
    transcription: "[…]\n\nContinue to love me. Yesterday, to-day, what longings for you, what tears for you! for you! for you! my life! my all! Farewell! Oh! love me forever, and never doubt the faithful heart of your lover, L.\n\nEver thine.\nEver mine.\nEver each other’s.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "lincoln-reverdy-johnson-1862-07-26",
    from: "Abraham Lincoln",
    to: "Reverdy Johnson",
    date: "26 July 1862",
    excerpt: true,
    placement: "j",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["justice", "civil-war"],
    searchText: "Lincoln Reverdy Johnson friends enemies 1862",
    transcription: "You are ready to say I apply to friends what is due only to enemies. I distrust the wisdom if not the sincerity of friends who would hold my hands while my enemies stab me. This appeal of professed friends has paralyzed me more in this struggle than any other one thing.\n\n[…]\n\nbut it may as well be understood, once for all, that I shall not surrender this game leaving any available card unplayed.\n\nYours truly,\nA. LINCOLN.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "chesterfield-son-1747-02-24",
    from: "Lord Chesterfield",
    to: "his son",
    date: "24 Feb 1747",
    excerpt: true,
    placement: "k",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["family"],
    searchText: "Chesterfield son Letter V 1747",
    transcription: "[…]\n\nMany young people adopt pleasures, for which they have not the least taste, only because they are called by that name. They often mistake so totally, as to imagine that debauchery is pleasure. You must allow that drunkenness, which is equally destructive to body and mind, is a fine pleasure. Gaming, that draws you into a thousand scrapes, leaves you penniless, and gives you the air and manners of an outrageous madman, is another most exquisite pleasure; is it not? As to running after women, the consequences of that vice are only the loss of one's nose, the total destruction of health, and, not unfrequently, the being run through the body.\n\nThese, you see, are all trifles; yet this is the catalogue of pleasures of most of those young people, who never reflecting themselves, adopt, indiscriminately, what others choose to call by the seducing name of pleasure. I am thoroughly persuaded you will not fall into such errors; and that, in the choice of your amusements, you will be directed by reason, and a discerning taste. The true pleasures of a gentleman are those of the table, but within the bound of moderation; good company, that is to say, people of merit; moderate play, which amuses, without any interested views; and sprightly gallant conversations with women of fashion and sense.\n\nThese are the real pleasures of a gentleman; which occasion neither sickness, shame, nor repentance. Whatever exceeds them, becomes low vice, brutal passion, debauchery, and insanity of, mind; all of which, far from giving satisfaction, bring on dishonor and disgrace. Adieu.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "keats-brawne-letter-xxxvii",
    from: "John Keats",
    to: "Fanny Brawne",
    date: "1820",
    excerpt: false,
    placement: "b",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["love", "memory"],
    searchText: "Keats Fanny Brawne Letter XXXVII",
    transcription: "I do not write this till the last,\nthat no eye may catch it.\n\nMy dearest Girl,\n\nI wish you could invent some means to make me at all happy without you. Every hour I am more and more concentrated in you; every thing else tastes like chaff in my Mouth. I feel it almost impossible to go to Italy—the fact is I cannot leave you, and shall never taste one minute’s content until it pleases chance to let me live with you for good. But I will not go on at this rate. A person in health as you are can have no conception of the horrors that nerves and a temper like mine go through. What Island do your friends propose retiring to? I should be happy to go with you there alone, but in company I should object to it; the backbitings and jealousies of new colonists who have nothing else to amuse themselves, is unbearable. Mr. Dilke came to see me yesterday, and gave me a very great deal more pain than pleasure. I shall never be able any more to endure the society of any of those who used to meet at Elm Cottage and Wentworth Place. The last two years taste like brass upon my Palate. If I cannot live with you I will live alone. I do not think my health will improve much while I am separated from you. For all this I am averse to seeing you—I cannot bear flashes of light and return into my gloom again. I am not so unhappy now as I should be if I had seen you yesterday. To be happy with you seems such an impossibility! it requires a luckier Star than mine! it will never be. I enclose a passage from one of your letters which I want you to alter a little—I want (if you will have it so) the matter express’d less coldly to me. If my health would bear it, I could write a Poem which I have in my head, which would be a consolation for people in such a situation as mine. I would show some one in Love as I am, with a person living in such Liberty as you do. Shakespeare always sums up matters in the most sovereign manner. Hamlet’s heart was full of such Misery as mine is when he said to Ophelia “Go to a Nunnery, go, go!” Indeed I should like to give up the matter at once—I should like to die. I am sickened at the brute world which you are smiling with. I hate men, and women more. I see nothing but thorns for the future—wherever I may be next winter, in Italy or nowhere, Brown will be living near you with his indecencies. I see no prospect of any rest. Suppose me in Rome—well, I should there see you as in a magic glass going to and from town at all hours,——I wish you could infuse a little confidence of human nature into my heart. I cannot muster any—the world is too brutal for me—I am glad there is such a thing as the grave—I am sure I shall never have any rest till I get there. At any rate I will indulge myself by never seeing any more Dilke or Brown or any of their Friends. I wish I was either in your arms full of faith or that a Thunder bolt would strike me.\n\nGod bless you.\n\nJ. K.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "unknown-airport-woman-2019",
    from: "Unknown",
    to: "The woman in the airport bathroom",
    date: "2019",
    excerpt: false,
    placement: "k",
    presentation: "contemporary-letter",
    provenance: "constructed-creative",
    tags: ["memory"],
    searchText: "unknown woman airport bathroom O'Hare stranger tissues decision memory 2019",
    transcription: "You probably don't remember me.\n\nI was crying in a bathroom stall at O'Hare.\n\nYou were washing your hands when I came out.\n\nYou didn't ask what happened.\n\nYou didn't tell me everything happens for a reason.\n\nYou looked at me in the mirror, reached into your purse, handed me a packet of tissues and said, “Whatever it is, don't make any decisions until you've eaten something.”\n\nThen you left.\n\nI ate.\n\nI didn't make the decision.\n\nYou were right.\n\nI have thought about you for seven years.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "elinore-stewart-coney-1910-04-05",
    from: "Elinore Stewart",
    to: "Mrs. Coney",
    date: "5 Apr 1910",
    year: 1910,
    /* Decorative postage only — not an authentic historical postal artifact.
       postalOrigin = documented US mailing jurisdiction for this published letter series
       (Letters of a Woman Homesteader), distinct from Wyoming place of authorship. */
    postalOrigin: "US",
    excerpt: true,
    placement: "d",
    presentation: "historical-paper",
    provenance: "documented-historical",
    tags: ["family", "memory"],
    searchText: "Elinore Stewart Coney 1910",
    transcription: "Dear Mrs. Coney,—\n\n[…]\n\nGale is just as thrifty as she can be and Bobby is steady and making money fast. Their baby is the dearest little thing. I have heard that Sedalia is to marry a Mormon bishop, but I doubt it. She puts on very disgusting airs about “our Bobby,” and she patronizes Gale most shamefully; but Gale, bless her unconscious heart, is so happy in her husband and son that she doesn’t know Sedalia is insulting.\n\nYour old friend with a new name,\n\nElinore Stewart.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "spotswood-rice-children-1864",
    from: "Spotswood Rice",
    to: "his children",
    date: "3 Sept 1864",
    excerpt: false,
    placement: "d",
    presentation: "historical-paper",
    group: "spotswood-rice-1864",
    threadId: "spotswood-rice-1864",
    tags: ["freedom", "family", "civil-war", "slavery"],
    searchText: "Spotswood Rice children Mary Glasgow soldiers 1864",
    transcription: "My Children I take my pen in hand to rite you A few lines to let you know that I have not forgot you and that I want to see you as bad as ever now my Dear Children I want you to be contented with whatever may be your lots be assured that I will have you if it cost me my life on the 28th of the mounth. 8 hundred White and 8 hundred blacke solders expects to start up the rivore to Glasgow and above there thats to be jeneraled by a jeneral that will give me both of you when they Come I expect to be with, them and expect to get you both in return. Dont be uneasy my children I expect to have you. If Diggs dont give you up this Government will and I feel confident that I will get you Your Miss Kaitty said that I tried to steal you But I'll let her know that god never intended for man to steal his own flesh and blood. If I had no cofidence in God I could have confidence in her But as it is If I ever had any Confidence in her I have none now and never expect to have And I want her to remember if she meets me with ten thousand soldiers she will meet her enemy I once thought that I had some respect for them but now my respects is worn out and have no sympathy for Slaveholders. And as for her cristianantty I expect the Devil has Such in hell You tell her from me that She is the frist Christian that I ever hard say that aman could Steal his own child especially out of human bondage\n\nYou can tell her that She can hold to you as long as she can I never would expect to ask her again to let you come to me because I know that the devil has got her hot set againsts that that is write now my Dear children I am a going to close my letter to you Give my love to all enquiring friends tell them all that we are well and want to see them very much and Corra and Mary receive the greater part of it you sefves Oh! My Dear children how I do want to see you\n\nSpotswood Rice",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "spotswood-rice-diggs-1864",
    from: "Spotswood Rice",
    to: "Kittey Diggs",
    date: "3 Sept 1864",
    excerpt: false,
    placement: "e",
    presentation: "historical-paper",
    group: "spotswood-rice-1864",
    threadId: "spotswood-rice-1864",
    tags: ["freedom", "justice", "family", "civil-war", "slavery"],
    searchText: "Spotswood Rice Kittey Diggs Mary child enemy 1864",
    transcription: "I received a leteter from Cariline telling me that you say I tried to steal to plunder my child away from you now I want you to understand that mary is my Child and she is a God given rite of my own and you may hold on to hear as long as you can but I want you to remembor this one thing that the longor you keep my Child from me the longor you will have to burn in hell and the qwicer youll get their for we are now makeing up a bout one thoughsand blacke troops to Come up tharough and when we come wo be to Copperhood rabbels and to the Slaveholding rebbels I want you to understand kittey diggs that where ever you and I meets we are enmays to each orthere I offered once to pay you forty dollers for my own Child but I am glad now that you did not accept it Just hold on now as long as you can and the worse it will be for you now you call my children your property not so with me my Children is my own and I expect to get them this whole Government gives chear to me and you cannot help your self\n\nSpotswood Rice",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "douglass-tubman-1868",
    from: "Frederick Douglass",
    to: "Harriet Tubman",
    date: "29 Aug 1868",
    excerpt: false,
    placement: "g",
    presentation: "historical-paper",
    tags: ["abolition", "freedom", "justice", "slavery"],
    searchText: "Frederick Douglass Harriet Tubman Underground Railroad heroism Rochester 1868",
    transcription: "Rochester, August 29, 1868\n\nDear Harriet: I am glad to know that the story of your eventful life has been written by a kind lady, and that the same is soon to be published. You ask for what you do not need when you call upon me for a word of commendation. I need such words from you far more than you can need them from me, especially where your superior labors and devotion to the cause of the lately enslaved of our land are known as I know them. The difference between us is very marked. Most that I have done and suffered in the service of our cause has been in public, and I have received much encouragement at every step of the way. You, on the other hand, have labored in a private way. I have wrought in the day — you in the night. I have had the applause of the crowd and the satisfaction that comes of being approved by the multitude, while the most that you have done has been witnessed by a few trembling, scarred, and foot-sore bondmen and women, whom you have led out of the house of bondage, and whose heartfelt \"God bless you\" has been your only reward. The midnight sky and the silent stars have been the witnesses of your devotion to freedom and of your heroism. Excepting John Brown — of sacred memory — I know of no one who has willingly encountered more perils and hardships to serve our enslaved people than you have. Much that you have done would seem improbable to those who do not know you as I know you. It is to me a great pleasure and a great privilege to bear testimony for your character and your works, and to say to those to whom you may come, that I regard you in every way truthful and trustworthy.\n\nYour friend,\n\nFrederick Douglass.",
    afterLetter: null,
    psConnection: null
  },
  {
    id: "noel-dad-2026",
    from: "Noèl",
    to: "Dad",
    date: "2 SEPT 2026",
    excerpt: false,
    placement: "j",
    presentation: "contemporary-letter",
    provenance: "authored-noel",
    tags: ["grief", "family", "loss", "faith", "memory"],
    searchText: "Noèl Dad father police accident Dallas granddaughter 5845 days minute",
    transcription: "Dad,\n\nThey say a lot can change in a day.\n\nSo it seems obvious to say that a lot can change in 5,844 days.\n\nExcept I realized today that it has actually been 5,845 days since I last saw you.\n\nSeptember 2 was 5,844 days ago. But I didn't see you that morning before you left for work.\n\nYou got up, as you had done so many mornings before, and went to work.\n\nIt was routine. It was just another day.\n\nYou were supposed to come home, as you had every other day before.\n\nWe were not supposed to answer the door and see two police officers standing on our porch.\n\nFor years after your accident, one of the police officers would bring Amazon packages to our house that had accidentally been delivered to his. Mom would always comment on how nice he and his wife were for doing that. I thought so too.\n\nThen one day, I was the one who answered the door.\n\nI looked him in the eyes and recognized him.\n\nHe was one of the officers who had stood on our porch that day.\n\nHe had aged. The years had left their mark, and I'm sure the job had too. But I knew those eyes.\n\nI'll never forget those eyes.\n\n5,845 days.\n\nI didn't know how I was going to get through the next minute without you. So I told myself: just get through this minute.\n\nMinute by minute.\n\nAnd I guess that's what I've done.\n\nIn all the time since I last saw you, I can't say everything has been bad. Some really amazing things have happened in my life. Things that make me wonder what it would feel like to have you here experiencing them alongside me.\n\nI've fallen in love with a great man who reminds me so much of you.\n\nYou have a beautiful, smart granddaughter named Dallas, whose smile reminds me of yours.\n\nShe's so smart, Daddy.\n\nShe loves music and dancing, just like I did when I was a little girl.\n\nI watch her in wonder, and now I finally understand that look you had when you looked at me and Candi.\n\nThat mixture of love and pride that I could see on your face.\n\nI get it now.\n\n5,845 days.\n\nThat's a lot of days without you, Dad.\n\nBut thanks to God, I still feel you in them.\n\nYou never left my side.",
    afterLetter: null,
    psConnection: null
  }
];
